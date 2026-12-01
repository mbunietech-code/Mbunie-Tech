<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Offboarding extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['effective_on' => 'date', 'completed_at' => 'datetime'];
    }

    public function successor()
    {
        return $this->belongsTo(User::class, 'successor_user_id');
    }
}
