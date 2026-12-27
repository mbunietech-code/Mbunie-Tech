<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Booking extends Model
{
    public const STATUSES = ['new', 'confirmed', 'done', 'cancelled'];

    protected $fillable = ['name', 'email', 'phone', 'topic', 'message', 'starts_at', 'slot_key', 'status', 'notes', 'handled_by', 'ip'];

    protected function casts(): array
    {
        return ['starts_at' => 'datetime'];
    }
}
