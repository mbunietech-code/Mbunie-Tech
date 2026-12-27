<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/** Reads our own Instagram professional account through Meta's official API. */
class Instagram
{
    private const HOST = 'https://graph.instagram.com';

    public static function configured(): bool
    {
        return (string) config('services.instagram.token') !== '';
    }

    /** The last successful reading, or null. */
    public static function snapshot(): ?array
    {
        $value = self::read('snapshot');

        return $value ? json_decode($value, true) : null;
    }

    public static function stale(): bool
    {
        $at = self::snapshot()['syncedAt'] ?? null;

        return ! $at || Carbon::parse($at)->lt(now()->subHour());
    }

    /** Returns an error message, or null when the reading was saved. */
    public static function sync(): ?string
    {
        if (! self::configured()) {
            return 'Instagram is not connected yet.';
        }

        try {
            $token = self::token();
            $profile = self::get('/me', ['fields' => 'username,followers_count,follows_count,media_count', 'access_token' => $token]);
            $media = self::get('/me/media', ['fields' => 'id,caption,media_type,permalink,timestamp,like_count,comments_count', 'limit' => 12, 'access_token' => $token]);
        } catch (Throwable $e) {
            // The exception text can contain the address, which carries the token.
            Log::warning('Instagram could not be read', ['type' => $e::class]);

            return 'Instagram did not answer. Check that the access token is still valid.';
        }

        $previous = self::snapshot();
        $snapshot = [
            'username' => (string) ($profile['username'] ?? ''),
            'followers' => (int) ($profile['followers_count'] ?? 0),
            'following' => (int) ($profile['follows_count'] ?? 0),
            'posts' => (int) ($profile['media_count'] ?? 0),
            'recent' => collect($media['data'] ?? [])->map(fn (array $m) => [
                'id' => (string) $m['id'],
                'caption' => mb_strimwidth((string) ($m['caption'] ?? ''), 0, 200, '…'),
                'type' => (string) ($m['media_type'] ?? ''),
                'url' => str_starts_with((string) ($m['permalink'] ?? ''), 'https://') ? $m['permalink'] : null,
                'likes' => (int) ($m['like_count'] ?? 0),
                'comments' => (int) ($m['comments_count'] ?? 0),
                'postedAt' => $m['timestamp'] ?? null,
            ])->all(),
            'syncedAt' => now()->toIso8601String(),
        ];
        self::write('snapshot', json_encode($snapshot));
        self::announce($previous, $snapshot);

        return null;
    }

    private static function announce(?array $previous, array $current): void
    {
        // The first reading would otherwise report every old post as new.
        if ($previous === null) {
            return;
        }

        $new = array_diff(array_column($current['recent'], 'id'), array_column($previous['recent'], 'id'));
        if ($new === [] || $current['posts'] <= $previous['posts']) {
            return;
        }

        $admins = User::where('status', 'active')->whereHas('roles.permissions', fn ($q) => $q->where('permission', 'users.view'))->get();
        Notify::once('instagram:'.reset($new), $admins, 'A new post is on the Instagram page.', '/admin/instagram');
    }

    /**
     * Long-lived tokens expire after 60 days, so a fresh one is requested weekly
     * and kept encrypted. A new token in the server settings takes priority.
     */
    private static function token(): string
    {
        $configured = (string) config('services.instagram.token');
        $source = hash('sha256', $configured);
        $stored = self::read('token');
        $saved = $stored ? json_decode(Crypt::decryptString($stored), true) : null;

        if (! $saved || $saved['source'] !== $source) {
            $saved = ['source' => $source, 'token' => $configured, 'at' => now()->toIso8601String()];
            self::write('token', Crypt::encryptString(json_encode($saved)));
        }

        if (Carbon::parse($saved['at'])->lt(now()->subDays(7))) {
            try {
                $fresh = self::get('/refresh_access_token', ['grant_type' => 'ig_refresh_token', 'access_token' => $saved['token']]);
                if (! empty($fresh['access_token'])) {
                    $saved = ['source' => $source, 'token' => $fresh['access_token'], 'at' => now()->toIso8601String()];
                    self::write('token', Crypt::encryptString(json_encode($saved)));
                }
            } catch (Throwable $e) {
                Log::warning('Instagram token could not be renewed', ['type' => $e::class]);
            }
        }

        return $saved['token'];
    }

    private static function get(string $path, array $query): array
    {
        return Http::timeout(10)->acceptJson()->get(self::HOST.$path, $query)->throw()->json();
    }

    private static function read(string $key): ?string
    {
        return DB::table('instagram_state')->where('key', $key)->value('value');
    }

    private static function write(string $key, string $value): void
    {
        DB::table('instagram_state')->updateOrInsert(['key' => $key], ['value' => $value, 'updated_at' => now()]);
    }
}
