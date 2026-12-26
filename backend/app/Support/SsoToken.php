<?php

namespace App\Support;

/**
 * Stateless HS256 SSO token shared by MbunieEduHub (issuer), the Laravel admin
 * and the Django file sharing platform (verifiers). Tokens are short-lived and
 * audience-scoped so a token for one target cannot be replayed on another.
 */
class SsoToken
{
    public const ISSUER = 'mbunie-edu';

    public static function issue(string $audience, array $claims, int $ttl = 90): string
    {
        $secret = (string) config('services.sso.secret');
        if ($secret === '') {
            throw new \RuntimeException('SSO_SHARED_SECRET is not configured.');
        }

        $now = time();
        $header = self::b64e(json_encode(['alg' => 'HS256', 'typ' => 'JWT'], JSON_UNESCAPED_SLASHES));
        $payload = self::b64e(json_encode([
            'iss' => self::ISSUER,
            'aud' => $audience,
            'sub' => strtolower(trim((string) ($claims['sub'] ?? ''))),
            'name' => (string) ($claims['name'] ?? ''),
            'role' => (string) ($claims['role'] ?? ''),
            'iat' => $now,
            'exp' => $now + $ttl,
            'jti' => bin2hex(random_bytes(8)),
        ], JSON_UNESCAPED_SLASHES));
        $signature = self::b64e(hash_hmac('sha256', "{$header}.{$payload}", $secret, true));

        return "{$header}.{$payload}.{$signature}";
    }

    public static function verify(string $token, string $audience): ?array
    {
        $secret = (string) config('services.sso.secret');
        if ($secret === '') {
            return null;
        }

        $parts = explode('.', $token);
        if (count($parts) !== 3) {
            return null;
        }

        [$headerPart, $payloadPart, $signaturePart] = $parts;
        $header = json_decode(self::b64d($headerPart), true);
        if (! is_array($header) || ($header['alg'] ?? '') !== 'HS256') {
            return null;
        }

        $expected = self::b64e(hash_hmac('sha256', "{$headerPart}.{$payloadPart}", $secret, true));
        if (! hash_equals($expected, $signaturePart)) {
            return null;
        }

        $claims = json_decode(self::b64d($payloadPart), true);
        if (! is_array($claims)) {
            return null;
        }

        $now = time();
        if (($claims['iss'] ?? '') !== self::ISSUER) {
            return null;
        }
        if (($claims['aud'] ?? '') !== $audience) {
            return null;
        }
        if (! is_int($claims['exp'] ?? null) || $claims['exp'] <= $now) {
            return null;
        }
        if (! is_int($claims['iat'] ?? null) || $claims['iat'] > $now + 60) {
            return null;
        }
        if (! is_string($claims['sub'] ?? null) || ! filter_var($claims['sub'], FILTER_VALIDATE_EMAIL)) {
            return null;
        }
        if (! is_string($claims['jti'] ?? null) || strlen($claims['jti']) < 8) {
            return null;
        }
        $roles = ['admin', 'super_admin', 'institution_admin', 'department_head', 'staff_member', 'employee'];
        if ($audience === 'mt') {
            $roles[] = 'user';
        }
        if (! in_array($claims['role'] ?? '', $roles, true)) {
            return null;
        }

        return $claims;
    }

    private static function b64e(string $data): string
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }

    private static function b64d(string $data): string
    {
        $remainder = strlen($data) % 4;
        if ($remainder) {
            $data .= str_repeat('=', 4 - $remainder);
        }

        return base64_decode(strtr($data, '-_', '+/'), true) ?: '';
    }
}
