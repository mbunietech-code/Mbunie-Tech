<?php

namespace App\Services;

use App\Models\Task;
use App\Models\User;
use App\Support\Access;
use App\Support\Audit;
use App\Support\Notify;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class TaskWorkflow
{
    private const TRANSITIONS = [
        'backlog' => ['planned', 'cancelled'],
        'planned' => ['backlog', 'in_progress', 'blocked', 'cancelled'],
        'in_progress' => ['planned', 'in_review', 'done', 'blocked', 'cancelled'],
        'in_review' => ['changes_requested', 'done', 'blocked'],
        'changes_requested' => ['in_progress', 'blocked', 'cancelled'],
        'blocked' => ['cancelled'],
        'done' => [],
        'cancelled' => ['backlog'],
    ];

    public function __construct(private Access $access) {}

    /** The statuses this user may move this task to right now. */
    public function available(Task $task, User $user): array
    {
        $targets = self::TRANSITIONS[$task->status] ?? [];

        // A blocked task returns to where it was, so blocking cannot skip review.
        if ($task->status === 'blocked' && $task->blocked_from) {
            $targets[] = $task->blocked_from;
        }

        return array_values(array_filter($targets, fn (string $to) => $this->permits($task, $user, $to)));
    }

    private function permits(Task $task, User $user, string $to): bool
    {
        $manages = $this->access->allows($user, 'tasks.manage', $task);
        $works = $manages || ($task->assignee_id === $user->id && $this->access->allows($user, 'tasks.update', $task));
        $reviews = $task->reviewer_id === $user->id
            && $task->assignee_id !== $user->id
            && $this->access->allows($user, 'tasks.approve', $task);

        if ($task->status === 'in_review' && in_array($to, ['done', 'changes_requested'], true)) {
            return $reviews;
        }

        if ($to === 'done' && $task->reviewer_id !== null) {
            return false;
        }

        if ($to === 'in_review' && $task->reviewer_id === null) {
            return false;
        }

        if ($to === 'cancelled' || $task->status === 'cancelled') {
            return $manages;
        }

        return $works;
    }

    public function move(Task $task, User $user, string $to, ?string $reason = null): void
    {
        DB::transaction(function () use ($task, $user, $to, $reason) {
            $task = Task::lockForUpdate()->findOrFail($task->id);

            if (! in_array($to, $this->available($task, $user), true)) {
                throw ValidationException::withMessages(['status' => 'You cannot move this task to that status.']);
            }

            if (in_array($to, ['blocked', 'cancelled', 'changes_requested'], true) && blank($reason)) {
                throw ValidationException::withMessages(['reason' => 'A reason is required.']);
            }

            if (in_array($to, ['in_progress', 'in_review', 'done'], true)
                && $task->dependencies()->where('tasks.status', '!=', 'done')->exists()) {
                throw ValidationException::withMessages(['status' => 'Finish the tasks this one depends on first.']);
            }

            if ($to === 'in_progress' && $task->assignee_id === null) {
                throw ValidationException::withMessages(['status' => 'Assign the task before starting it.']);
            }

            $from = $task->status;
            $task->update([
                'status' => $to,
                'blocked_from' => $to === 'blocked' ? $from : null,
                'status_reason' => $reason,
                'completed_at' => $to === 'done' ? now() : null,
            ]);

            Audit::log('task.status', $task, ['from' => $from, 'to' => $to, 'reason' => $reason]);

            $people = [$task->assignee, $to === 'in_review' ? $task->reviewer : null, ...$task->watchers];
            if ($to === 'blocked') {
                $people[] = $task->project->manager;
            }
            Notify::send($people, "Task \"{$task->title}\" is now ".str_replace('_', ' ', $to).'.', route('tasks.show', $task, false));
        });
    }
}
