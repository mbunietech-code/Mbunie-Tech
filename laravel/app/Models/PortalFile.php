<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PortalFile extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['shared' => 'boolean'];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
