<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LeaveBalance extends Model
{
    protected $guarded = ['id'];

    public function type()
    {
        return $this->belongsTo(LeaveType::class, 'leave_type_id');
    }
}
