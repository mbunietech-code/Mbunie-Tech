<?php

namespace App\Support;

use App\Models\AuditEvent;
use Illuminate\Database\Eloquent\Model;

class Audit
{
    private const HIDDEN = ['password', 'remember_token', 'token', 'token_hash'];

    public static function log(string $action, ?Model $subject = null, array $changes = []): void
    {
        AuditEvent::create([
            'actor_id' => auth()->id(),
            'action' => $action,
            'subject_type' => $subject ? class_basename($subject) : null,
            'subject_id' => $subject?->getKey(),
            'changes' => array_diff_key($changes, array_flip(self::HIDDEN)) ?: null,
            'ip' => app()->runningInConsole() ? null : request()->ip(),
            'created_at' => now(),
        ]);
    }
}
