<?php

namespace App\Notifications;

use Illuminate\Auth\Notifications\VerifyEmail as BaseVerifyEmail;
use Illuminate\Support\Facades\URL;

class VerifyEmail extends BaseVerifyEmail
{
    /** Signed over the path only, then placed on the public site's address. */
    protected function verificationUrl($notifiable): string
    {
        $path = URL::temporarySignedRoute('auth.verify', now()->addDay(), [
            'id' => $notifiable->getKey(),
            'hash' => sha1($notifiable->getEmailForVerification()),
        ], false);

        return rtrim(config('site.url'), '/').$path;
    }
}
