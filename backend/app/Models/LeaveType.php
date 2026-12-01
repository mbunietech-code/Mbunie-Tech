<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LeaveType extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['allow_negative' => 'boolean', 'requires_hr' => 'boolean', 'active' => 'boolean'];
    }
}
