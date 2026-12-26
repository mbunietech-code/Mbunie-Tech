<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ChecklistItem extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['done' => 'boolean'];
    }
}
