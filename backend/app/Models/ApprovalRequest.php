<?php

namespace App\Models;

use App\Support\Scopable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class ApprovalRequest extends Model implements Scopable
{
    protected $guarded = ['id'];

    public function requester()
    {
        return $this->belongsTo(User::class, 'requester_id');
    }

    public function assignments()
    {
        return $this->hasMany(ApprovalAssignment::class)->orderBy('revision')->orderBy('position')->orderBy('id');
    }

    public function workflow()
    {
        return $this->belongsTo(ApprovalWorkflow::class, 'approval_workflow_id');
    }

    public function subject()
    {
        return $this->morphTo();
    }

    public function applyScope(Builder $query, User $user, string $scope): void
    {
        match ($scope) {
            'own' => $query->where('approval_requests.requester_id', $user->id),
            'team' => $query->whereIn('approval_requests.requester_id', $user->reportIdsQuery()),
            'department' => $query->whereIn('approval_requests.department_id', $user->departmentIds()),
            default => $query->whereRaw('1 = 0'),
        };
    }
}
