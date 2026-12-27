<?php

namespace Tests\Feature;

use App\Models\User;
use App\Notifications\VerifyEmail;
use Database\Seeders\RoleSeeder;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

class AccountRecoveryTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
        Notification::fake();
        config(['mail.default' => 'smtp', 'site.url' => 'https://example.test']);
    }

    private function registration(string $email = 'new@example.com'): array
    {
        return [
            'name' => 'New Client', 'email' => $email, 'password' => 'secret-pass-123',
            'password_confirmation' => 'secret-pass-123', 'consent' => '1',
        ];
    }

    public function test_a_reset_link_leads_to_a_new_password(): void
    {
        $user = User::factory()->create(['status' => 'active', 'email' => 'ann@example.com']);

        $this->postJson('/api/auth/forgot-password', ['email' => 'ann@example.com'])->assertOk();

        $token = '';
        Notification::assertSentTo($user, ResetPassword::class, function (ResetPassword $n) use (&$token, $user) {
            $token = $n->token;
            $this->assertStringStartsWith('https://example.test/reset-password/'.$token.'?email=', $n->toMail($user)->actionUrl);

            return true;
        });

        $payload = ['token' => $token, 'email' => 'ann@example.com', 'password' => 'brand-new-pass-9', 'password_confirmation' => 'brand-new-pass-9'];
        $this->postJson('/api/auth/reset-password', $payload)->assertOk();
        $this->assertTrue(Hash::check('brand-new-pass-9', $user->fresh()->password));

        // A link works once.
        $this->postJson('/api/auth/reset-password', $payload)->assertStatus(422);
    }

    public function test_the_reply_does_not_reveal_who_has_an_account(): void
    {
        $this->postJson('/api/auth/forgot-password', ['email' => 'nobody@example.com'])
            ->assertOk()->assertJsonPath('message', 'If that address has an account, a reset link is on its way.');
        Notification::assertNothingSent();
    }

    public function test_suspended_accounts_get_no_link(): void
    {
        User::factory()->create(['status' => 'suspended', 'email' => 'off@example.com']);

        $this->postJson('/api/auth/forgot-password', ['email' => 'off@example.com'])->assertOk();
        Notification::assertNothingSent();
    }

    public function test_it_says_so_when_email_is_not_set_up(): void
    {
        config(['mail.default' => 'log']);

        $this->postJson('/api/auth/forgot-password', ['email' => 'a@example.com'])->assertStatus(503);
    }

    public function test_weak_passwords_and_bad_tokens_are_refused(): void
    {
        $user = User::factory()->create(['status' => 'active', 'email' => 'bo@example.com']);
        $base = ['email' => 'bo@example.com', 'token' => Password::createToken($user)];

        $this->postJson('/api/auth/reset-password', $base + ['password' => 'short', 'password_confirmation' => 'short'])->assertStatus(422);
        $this->postJson('/api/auth/reset-password', ['token' => 'wrong'] + $base + ['password' => 'long-enough-1234', 'password_confirmation' => 'long-enough-1234'])->assertStatus(422);
    }

    public function test_a_new_account_must_confirm_its_email_before_signing_in(): void
    {
        $this->postJson('/api/auth/register', $this->registration())
            ->assertCreated()->assertJsonPath('verify', true)->assertJsonPath('user', null);
        $this->assertGuest();

        $user = User::where('email', 'new@example.com')->firstOrFail();
        $login = ['email' => 'new@example.com', 'password' => 'secret-pass-123'];
        $this->postJson('/api/auth/login', $login)->assertStatus(422)->assertJsonValidationErrors('unverified');
        $this->assertGuest();

        $url = '';
        Notification::assertSentTo($user, VerifyEmail::class, function (VerifyEmail $n) use (&$url, $user) {
            $url = $n->toMail($user)->actionUrl;

            return true;
        });
        $this->assertStringStartsWith('https://example.test/api/auth/verify/', $url);

        $this->get(substr($url, strlen('https://example.test')))->assertRedirect('https://example.test/login?verified=1');
        $this->assertNotNull($user->fresh()->email_verified_at);
        $this->postJson('/api/auth/login', $login)->assertOk()->assertJsonPath('redirect', '/portal');
    }

    public function test_a_tampered_confirmation_link_is_refused(): void
    {
        $this->postJson('/api/auth/register', $this->registration())->assertCreated();
        $user = User::where('email', 'new@example.com')->firstOrFail();

        $this->get('/api/auth/verify/'.$user->id.'/'.sha1($user->email).'?expires=9999999999&signature=nope')->assertForbidden();
        $this->assertNull($user->fresh()->email_verified_at);
    }

    public function test_the_confirmation_email_can_be_sent_again(): void
    {
        $this->postJson('/api/auth/register', $this->registration())->assertCreated();
        $user = User::where('email', 'new@example.com')->firstOrFail();

        $this->postJson('/api/auth/resend-verification', ['email' => 'new@example.com'])->assertOk();
        Notification::assertSentToTimes($user, VerifyEmail::class, 2);
    }

    public function test_without_a_mailer_registration_signs_in_at_once(): void
    {
        config(['mail.default' => 'log']);

        $this->postJson('/api/auth/register', $this->registration())->assertCreated()->assertJsonPath('redirect', '/portal');
        $this->assertAuthenticated();
        Notification::assertNothingSent();
    }
}
