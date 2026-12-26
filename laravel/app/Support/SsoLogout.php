<?php

namespace App\Support;

/**
 * Builds a short-lived, signed URL that ends the MbunieEduHub session after
 * the user signs out of a system they entered through EduHub SSO.
 */
class SsoLogout
{
    public static function url(string $path = '/login'): ?string
    {
        $secret = (string) config('services.sso.secret');
        if ($secret === '') {
            return null;
        }

        $edu = rtrim((string) config('services.sso.edu_url', 'https://mbuniehub.com'), '/');
        $redirect = rtrim((string) config('app.url'), '/').$path;
        $exp = time() + 300;
        $sig = hash_hmac('sha256', "logout\n{$redirect}\n{$exp}", $secret);

        return $edu.'/sso/logout?'.http_build_query([
            'redirect' => $redirect,
            'exp' => $exp,
            'sig' => $sig,
        ]);
    }
}
