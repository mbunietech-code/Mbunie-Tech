<?php

namespace App\Models;

use App\Support\Scopable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class Task extends Model implements Scopable
{
    public const STATUSES = ['backlog', 'planned', 'in_progress', 'in_review', 'changes_requested', 'blocked', 'done', 'cancelled'];

    public const PRIORITIES = ['low', 'medium', 'high', 'urgent'];

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['start_on' => 'date', 'due_on' => 'date', 'completed_at' => 'datetime'];
    }

    public function project()
    {
        return $this->belongsTo(Project::class);
    }

    public function assignee()
    {
        return $this->belongsTo(User::class, 'assignee_id');
    }

    public function reviewer()
    {
        return $this->belongsTo(User::class, 'reviewer_id');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'creator_id');
    }

    public function comments()
    {
        return $this->hasMany(Comment::class)->oldest();
    }

    public function checklist()
    {
        return $this->hasMany(ChecklistItem::class);
    }

    public function attachments()
    {
        return $this->hasMany(Attachment::class);
    }

    public function watchers()
    {
        return $this->belongsToMany(User::class, 'task_participants')->wherePivot('kind', 'watcher');
    }

    public function collaborators()
    {
        return $this->belongsToMany(User::class, 'task_participants')->wherePivot('kind', 'collaborator');
    }

    public function dependencies()
    {
        return $this->belongsToMany(Task::class, 'task_dependencies', 'task_id', 'depends_on_id');
    }

    public function isOverdue(): bool
    {
        return $this->due_on && $this->due_on->isBefore(today()) && ! in_array($this->status, ['done', 'cancelled'], true);
    }

    public function applyScope(Builder $query, User $user, string $scope): void
    {
        match ($scope) {
            'own' => $query->where(fn ($q) => $q
                ->where('tasks.assignee_id', $user->id)
                ->orWhere('tasks.creator_id', $user->id)
                ->orWhere('tasks.reviewer_id', $user->id)
                ->orWhereIn('tasks.id', DB::table('task_participants')->select('task_id')->where('user_id', $user->id))),
            'team' => $query->whereIn('tasks.assignee_id', $user->reportIdsQuery()),
            'department' => $query->whereIn('tasks.project_id', Project::query()->select('id')->whereIn('department_id', $user->departmentIds())),
            'project' => $query->whereIn('tasks.project_id', Project::idsFor($user)),
            default => $query->whereRaw('1 = 0'),
        };
    }
}
