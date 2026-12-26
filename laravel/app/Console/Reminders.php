<?php

namespace App\Console;

use App\Models\ApprovalAssignment;
use App\Models\Employee;
use App\Models\Task;
use App\Models\User;
use App\Services\ApprovalEngine;
use App\Support\Notify;

/** Safe to run repeatedly: every reminder has a key that is used once. */
class Reminders
{
    public function __construct(private ApprovalEngine $engine) {}

    public function run(): int
    {
        return $this->tasks() + $this->approvals() + $this->employment();
    }

    private function tasks(): int
    {
        $sent = 0;

        Task::with('assignee', 'project.manager')->whereNotIn('status', ['done', 'cancelled'])
            ->whereNotNull('due_on')->whereDate('due_on', '<=', today()->addDay())->get()
            ->each(function (Task $task) use (&$sent) {
                $overdue = $task->isOverdue();
                $sent += (int) Notify::once(
                    'task:'.$task->id.':'.($overdue ? 'overdue' : 'due').':'.$task->due_on->toDateString(),
                    $overdue ? [$task->assignee, $task->project->manager] : [$task->assignee],
                    "Task \"{$task->title}\" ".($overdue ? 'is overdue.' : 'is due soon.'),
                    route('tasks.show', $task, false),
                );
            });

        return $sent;
    }

    private function approvals(): int
    {
        $sent = 0;

        ApprovalAssignment::with('request.requester.employee')->where('status', 'pending')
            ->whereNotNull('escalate_after_hours')->get()
            ->filter(fn ($a) => $a->activated_at?->lte(now()->subHours($a->escalate_after_hours)))
            ->each(function (ApprovalAssignment $a) use (&$sent) {
                $request = $a->request;
                // Escalation tells the requester's manager; it never decides the request.
                $managerId = $request->requester->employee?->manager_user_id;
                $people = $this->engine->eligible($a, $request)
                    ->when($managerId, fn ($c) => $c->concat(User::whereKey($managerId)->get()));

                $sent += (int) Notify::once("approval:{$a->id}:escalated", $people,
                    "Overdue approval: {$request->title}", route('approvals.show', $request, false));
            });

        return $sent;
    }

    private function employment(): int
    {
        $sent = 0;
        $hr = User::where('status', 'active')
            ->whereHas('roles.permissions', fn ($q) => $q->where('permission', 'employees.manage'))->get();

        foreach (['probation_ends_on' => 'Probation', 'contract_ends_on' => 'Contract'] as $column => $label) {
            Employee::with('user')->where('employment_status', '!=', 'offboarded')
                ->whereDate($column, '>=', today())->whereDate($column, '<=', today()->addDays(30))->get()
                ->each(function (Employee $e) use (&$sent, $hr, $column, $label) {
                    if ($hr->isEmpty()) {
                        return; // Do not burn the key while nobody can receive it.
                    }
                    $sent += (int) Notify::once("employee:{$e->id}:{$column}:{$e->$column->toDateString()}", $hr,
                        "{$label} for {$e->user->name} ends on {$e->$column->format('j M Y')}.",
                        route('employees.show', $e, false));
                });
        }

        return $sent;
    }
}
