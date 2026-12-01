<?php

namespace App\Support;

use App\Models\User;
use App\Notifications\InApp;
use Illuminate\Support\Facades\DB;

class Notify
{
    /** @param iterable<int, User|null> $users */
    public static function send(iterable $users, string $message, string $url): void
    {
        collect($users)
            ->filter(fn (?User $u) => $u && $u->isActive() && $u->id !== auth()->id())
            ->unique('id')
            ->each(fn (User $u) => $u->notify(new InApp($message, $url)));
    }

    /** Send once per key, even if the scheduled job is retried. */
    public static function once(string $key, iterable $users, string $message, string $url): bool
    {
        return DB::transaction(function () use ($key, $users, $message, $url) {
            if (! DB::table('reminder_log')->insertOrIgnore(['dedupe_key' => $key, 'sent_at' => now()])) {
                return false;
            }

            self::send($users, $message, $url);

            return true;
        });
    }
}
