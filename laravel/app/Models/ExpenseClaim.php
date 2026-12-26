<?php

namespace App\Models;

use App\Support\Scopable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class ExpenseClaim extends Model implements Scopable
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['spent_on' => 'date', 'paid_at' => 'datetime', 'amount_minor' => 'integer'];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function approval()
    {
        return $this->morphOne(ApprovalRequest::class, 'subject');
    }

    /** "approved" is not "paid": payment is recorded separately. */
    public function onApproval(string $status): void
    {
        $this->update(['status' => $status === 'config_issue' ? 'pending' : $status]);
    }

    public function applyScope(Builder $query, User $user, string $scope): void
    {
        match ($scope) {
            'own' => $query->where('expense_claims.user_id', $user->id),
            'team' => $query->whereIn('expense_claims.user_id', $user->reportIdsQuery()),
            'department' => $query->whereIn('expense_claims.user_id', Employee::query()->select('user_id')->whereIn('department_id', $user->departmentIds())),
            default => $query->whereRaw('1 = 0'),
        };
    }
}
