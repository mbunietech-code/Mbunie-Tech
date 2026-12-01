<?php

namespace App\Models;

use App\Support\Scopable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class Project extends Model implements Scopable
{
    public const STATUSES = ['planned', 'active', 'on_hold', 'completed', 'cancelled'];

    public const HEALTH = ['on_track', 'at_risk', 'off_track'];

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['start_on' => 'date', 'due_on' => 'date', 'archived_at' => 'datetime', 'portal_visible' => 'boolean'];
    }

    public function client()
    {
        return $this->belongsTo(Client::class);
    }

    public function updates()
    {
        return $this->hasMany(ProjectUpdate::class);
    }

    public function deliverables()
    {
        return $this->hasMany(Deliverable::class);
    }

    public function portalFiles()
    {
        return $this->hasMany(PortalFile::class);
    }

    public function portalMessages()
    {
        return $this->hasMany(PortalMessage::class);
    }

    public function department()
    {
        return $this->belongsTo(Department::class);
    }

    public function manager()
    {
        return $this->belongsTo(User::class, 'manager_user_id');
    }

    public function members()
    {
        return $this->belongsToMany(User::class, 'project_members');
    }

    public function tasks()
    {
        return $this->hasMany(Task::class);
    }

    public function isOverdue(): bool
    {
        return $this->due_on && $this->due_on->isBefore(today()) && ! in_array($this->status, ['completed', 'cancelled'], true);
    }

    /** Ids of projects the user manages or is a member of. */
    public static function idsFor(User $user)
    {
        return static::query()->select('projects.id')->where(fn ($q) => $q
            ->where('projects.manager_user_id', $user->id)
            ->orWhereIn('projects.id', DB::table('project_members')->select('project_id')->where('user_id', $user->id)));
    }

    public function applyScope(Builder $query, User $user, string $scope): void
    {
        match ($scope) {
            'own' => $query->where('projects.manager_user_id', $user->id),
            'team' => $query->whereIn('projects.manager_user_id', $user->reportIdsQuery()),
            'department' => $query->whereIn('projects.department_id', $user->departmentIds()),
            'project' => $query->whereIn('projects.id', static::idsFor($user)),
            default => $query->whereRaw('1 = 0'),
        };
    }
}
