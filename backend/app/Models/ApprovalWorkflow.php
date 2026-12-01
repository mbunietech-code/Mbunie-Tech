<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ApprovalWorkflow extends Model
{
    public const TYPES = ['general', 'expense', 'leave', 'leave_hr'];

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['active' => 'boolean'];
    }

    public function steps()
    {
        return $this->hasMany(ApprovalStep::class)->orderBy('position')->orderBy('id');
    }

    public function department()
    {
        return $this->belongsTo(Department::class);
    }

    public function fallbackRole()
    {
        return $this->belongsTo(Role::class, 'fallback_role_id');
    }
}
