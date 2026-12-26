<?php

namespace App\Models;

use App\Support\Scopable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class Employee extends Model implements Scopable
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['hired_on' => 'date', 'probation_ends_on' => 'date', 'contract_ends_on' => 'date', 'ended_on' => 'date'];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function department()
    {
        return $this->belongsTo(Department::class);
    }

    public function position()
    {
        return $this->belongsTo(Position::class);
    }

    public function manager()
    {
        return $this->belongsTo(User::class, 'manager_user_id');
    }

    public function applyScope(Builder $query, User $user, string $scope): void
    {
        match ($scope) {
            'own' => $query->where('employees.user_id', $user->id),
            'team' => $query->where('employees.manager_user_id', $user->id),
            'department' => $query->whereIn('employees.department_id', $user->departmentIds()),
            'project' => $query->whereIn('employees.user_id', DB::table('project_members')->select('user_id')
                ->whereIn('project_id', Project::idsFor($user))),
            default => $query->whereRaw('1 = 0'),
        };
    }
}
