<?php

namespace App\Support;

use Illuminate\Support\Facades\Log;
use Throwable;

class Mailer
{
    /** "log" and "array" only record messages; nothing reaches an inbox. */
    public static function configured(): bool
    {
        return ! in_array(config('mail.default'), ['log', 'array', null], true);
    }

    public static function mustVerifyEmail(): bool
    {
        $setting = config('accounts.require_email_verification');

        return $setting === null || $setting === '' ? self::configured() : filter_var($setting, FILTER_VALIDATE_BOOL);
    }

    /** A mail server that is down must not break the request that triggered the message. */
    public static function attempt(callable $send): void
    {
        try {
            $send();
        } catch (Throwable $e) {
            Log::error('Email could not be sent', ['error' => $e->getMessage()]);
        }
    }
}
