<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Invitation extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['expires_at' => 'datetime', 'accepted_at' => 'datetime'];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /** Issues a fresh link and voids earlier ones. Only the hash is stored. */
    public static function issue(User $user, ?int $invitedBy = null): string
    {
        static::where('user_id', $user->id)->whereNull('accepted_at')->delete();
        $token = Str::random(48);
        static::create([
            'user_id' => $user->id,
            'token_hash' => hash('sha256', $token),
            'invited_by' => $invitedBy,
            'expires_at' => now()->addDays(3),
        ]);

        return route('invitation.show', $token);
    }

    public static function findUsable(string $token): ?self
    {
        return static::where('token_hash', hash('sha256', $token))
            ->whereNull('accepted_at')
            ->where('expires_at', '>', now())
            ->whereHas('user', fn ($q) => $q->where('status', 'invited')
                ->where(fn ($w) => $w->where('type', 'staff')->orWhereHas('client', fn ($c) => $c->where('portal_enabled', true))))
            ->first();
    }
}
