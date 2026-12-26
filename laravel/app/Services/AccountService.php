<?php

namespace App\Services;

use App\Models\Employee;
use App\Models\Offboarding;
use App\Models\Role;
use App\Models\Task;
use App\Models\User;
use App\Support\Audit;
use App\Support\Notify;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AccountService
{
    /** True when removing this user's admin power would leave nobody able to manage the system. */
    public function isLastAdmin(User $user): bool
    {
        $admins = User::query()->where('status', 'active')
            ->whereHas('roles.permissions', fn ($q) => $q->where('permission', 'users.manage')->where('scope', 'company'))
            ->whereHas('roles.permissions', fn ($q) => $q->where('permission', 'roles.manage')->where('scope', 'company'))
            ->pluck('id');

        return $admins->count() === 1 && $admins->first() === $user->id;
    }

    public function suspend(User $user): void
    {
        if ($this->isLastAdmin($user)) {
            throw ValidationException::withMessages(['status' => 'This is the last administrator. Appoint a replacement first.']);
        }

        $user->forceFill(['status' => 'suspended', 'remember_token' => null])->save();
        $this->revokeSessions($user);
        DB::table('invitations')->where('user_id', $user->id)->whereNull('accepted_at')->delete();
        Audit::log('user.suspended', $user);
    }

    public function revokeSessions(User $user): void
    {
        DB::table('sessions')->where('user_id', $user->id)->delete();
    }

    /** Runs on the effective date. History stays; only access and open work move. */
    public function completeOffboarding(Offboarding $offboarding): void
    {
        DB::transaction(function () use ($offboarding) {
            $offboarding = Offboarding::lockForUpdate()->findOrFail($offboarding->id);

            if ($offboarding->completed_at) {
                return;
            }

            $employee = Employee::with('user')->findOrFail($offboarding->employee_id);
            $user = $employee->user;
            $successor = $offboarding->successor_user_id ? User::find($offboarding->successor_user_id) : null;
            $successor = $successor?->isActive() ? $successor : null;

            $this->suspend($user);

            $open = Task::whereNotIn('status', ['done', 'cancelled']);
            $assigned = (clone $open)->where('assignee_id', $user->id)->get();

            foreach ($assigned as $task) {
                // A successor cannot review their own work.
                $task->update([
                    'assignee_id' => $successor?->id,
                    'reviewer_id' => $successor && $task->reviewer_id === $successor->id ? $task->project->manager_user_id : $task->reviewer_id,
                    'status' => $successor ? $task->status : 'planned',
                    'blocked_from' => $successor ? $task->blocked_from : null,
                ]);
                Audit::log('task.transferred', $task, ['from' => $user->id, 'to' => $successor?->id]);
            }

            (clone $open)->where('reviewer_id', $user->id)->get()->each(function (Task $task) use ($successor) {
                $task->update(['reviewer_id' => $successor && $successor->id !== $task->assignee_id ? $successor->id : null,
                    'status' => $task->status === 'in_review' && ! $successor ? 'in_progress' : $task->status]);
            });

            DB::table('role_user')->where('user_id', $user->id)->delete();
            $employee->update(['employment_status' => 'offboarded', 'ended_on' => $offboarding->effective_on]);
            $offboarding->update(['completed_at' => now(), 'tasks_transferred' => $assigned->count()]);
            Audit::log('employee.offboarded', $employee);

            Notify::send(
                User::whereIn('id', array_filter([$offboarding->started_by, $successor?->id]))->get(),
                "Offboarding of {$user->name} is complete; {$assigned->count()} open task(s) ".($successor ? 'were transferred.' : 'are now unassigned.'),
                route('employees.show', $employee, false),
            );
        });
    }

    public function defaultRoleId(): ?int
    {
        return Role::where('slug', 'employee')->value('id');
    }
}
