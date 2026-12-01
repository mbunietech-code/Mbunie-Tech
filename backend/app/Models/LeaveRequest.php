<?php

namespace App\Models;

use App\Support\Scopable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class LeaveRequest extends Model implements Scopable
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['start_on' => 'date', 'end_on' => 'date'];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function type()
    {
        return $this->belongsTo(LeaveType::class, 'leave_type_id');
    }

    public function approval()
    {
        return $this->morphOne(ApprovalRequest::class, 'subject');
    }

    /** Called by the approval engine inside its transaction. */
    public function onApproval(string $status): void
    {
        $map = ['approved' => 'approved', 'rejected' => 'rejected', 'cancelled' => 'cancelled',
            'changes_requested' => 'changes_requested', 'pending' => 'pending', 'config_issue' => 'pending'];

        if ($status === 'approved' && $this->status !== 'approved') {
            LeaveBalance::where(['user_id' => $this->user_id, 'leave_type_id' => $this->leave_type_id, 'year' => $this->start_on->year])
                ->lockForUpdate()->firstOrFail()->increment('used_days', (float) $this->days);
        }

        $this->update(['status' => $map[$status]]);
    }

    public function applyScope(Builder $query, User $user, string $scope): void
    {
        match ($scope) {
            'own' => $query->where('leave_requests.user_id', $user->id),
            'team' => $query->whereIn('leave_requests.user_id', $user->reportIdsQuery()),
            'department' => $query->whereIn('leave_requests.user_id', Employee::query()->select('user_id')->whereIn('department_id', $user->departmentIds())),
            default => $query->whereRaw('1 = 0'),
        };
    }
}
