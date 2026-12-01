<?php

namespace App\Models;

use App\Support\Scopable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Department extends Model implements Scopable
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['archived_at' => 'datetime'];
    }

    public function head()
    {
        return $this->belongsTo(User::class, 'head_user_id');
    }

    public function positions()
    {
        return $this->hasMany(Position::class);
    }

    public function employees()
    {
        return $this->hasMany(Employee::class);
    }

    public function applyScope(Builder $query, User $user, string $scope): void
    {
        in_array($scope, ['own', 'department'], true)
            ? $query->whereIn('departments.id', $user->departmentIds())
            : $query->whereRaw('1 = 0');
    }
}
