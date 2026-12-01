<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ApprovalAssignment extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['activated_at' => 'datetime', 'decided_at' => 'datetime'];
    }

    public function request()
    {
        return $this->belongsTo(ApprovalRequest::class, 'approval_request_id');
    }

    public function approver()
    {
        return $this->belongsTo(User::class, 'approver_id');
    }

    public function role()
    {
        return $this->belongsTo(Role::class);
    }

    public function decider()
    {
        return $this->belongsTo(User::class, 'decided_by');
    }
}
