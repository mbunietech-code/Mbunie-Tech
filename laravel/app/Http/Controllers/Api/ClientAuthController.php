<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Client;
use App\Models\Employee;
use App\Models\Role;
use App\Models\User;
use App\Notifications\VerifyEmail;
use App\Support\Audit;
use App\Support\Mailer;
use App\Support\SsoLogout;
use App\Support\SsoToken;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;

/**
 * Unified public sign-in for clients and staff. Clients can create their own
 * account; staff accounts are created by administrators or EduHub SSO.
 */
class ClientAuthController extends Controller
{
    public function csrf(): Response
    {
        return response()->noContent();
    }

    private function payload(User $user): array
    {
        $staff = $user->isStaff();

        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'type' => $staff ? 'staff' : 'client',
            'redirect' => $staff ? '/admin' : '/portal',
        ];
    }

    public function register(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:120'],
            'email' => ['required', 'email', 'max:190', 'unique:users,email'],
            'company' => ['nullable', 'string', 'max:160'],
            'phone' => ['nullable', 'string', 'max:40'],
            'password' => ['required', 'string', 'max:200', 'confirmed', Password::min(10)->letters()->numbers()],
            'consent' => ['accepted'],
            'website' => ['nullable', 'string', 'max:200'],
        ]);

        // Honeypot: fill only by bots. Pretend it worked without creating anything.
        if (! blank($data['website'] ?? null)) {
            return response()->json(['user' => null, 'redirect' => '/login'], 201);
        }

        $email = Str::lower(trim($data['email']));
        $baseName = trim((string) ($data['company'] ?? '')) ?: $data['name'];
        $clientName = $baseName;
        $counter = 2;
        while (Client::where('name', $clientName)->exists()) {
            $clientName = $baseName.' ('.$counter++.')';
        }

        // One transaction: never leave a client record without its sign-in.
        $mustVerify = Mailer::mustVerifyEmail();

        $user = DB::transaction(function () use ($data, $email, $clientName, $mustVerify) {
            $client = Client::create([
                'name' => $clientName,
                'phone' => $data['phone'] ?? null,
                'portal_enabled' => true,
            ]);

            $user = User::create([
                'name' => $data['name'],
                'email' => $email,
                'password' => $data['password'],
                'status' => 'active',
                'last_login_at' => now(),
            ]);
            $user->forceFill([
                'type' => 'client',
                'client_id' => $client->id,
                'email_verified_at' => $mustVerify ? null : now(),
            ])->save();

            return $user;
        });

        Audit::log('auth.registered', $user);

        if ($mustVerify) {
            Mailer::attempt(fn () => $user->notify(new VerifyEmail));

            return response()->json(['user' => null, 'verify' => true, 'redirect' => '/login'], 201);
        }

        Auth::guard('web')->login($user, false);
        $request->session()->regenerate();

        return response()->json(['user' => $this->payload($user->fresh()), 'redirect' => '/portal'], 201);
    }

    public function login(Request $request): JsonResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email', 'max:190'],
            'password' => ['required', 'string', 'max:200'],
            'remember' => ['sometimes', 'boolean'],
        ]);

        $email = Str::lower(trim($data['email']));
        if (! Auth::attempt(['email' => $email, 'password' => $data['password'], 'status' => 'active'], (bool) ($data['remember'] ?? false))) {
            Audit::log('auth.failed', null, ['email' => $email]);
            throw ValidationException::withMessages(['email' => 'These details do not match an active account.']);
        }

        $user = $request->user();
        if (! $user->isActive() || (! $user->isStaff() && ! $user->isClient())) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            throw ValidationException::withMessages(['email' => 'These details do not match an active account.']);
        }

        if ($user->isClient() && ! $user->hasVerifiedEmail() && Mailer::mustVerifyEmail()) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            throw ValidationException::withMessages(['unverified' => 'Confirm your email first. Open the link we sent you.']);
        }

        $request->session()->regenerate();
        $user->update(['last_login_at' => now()]);
        Audit::log('auth.login', $user);

        return response()->json([
            'user' => $this->payload($user->fresh()),
            'redirect' => $user->isStaff() ? '/admin' : '/portal',
        ]);
    }

    public function me(Request $request): JsonResponse
    {
        $user = $request->user();
        abort_unless($user && $user->isActive() && ($user->isStaff() || $user->isClient()), 401, 'Unauthenticated.');

        return response()->json(['user' => $this->payload($user)]);
    }

    /**
     * Sign in with a short-lived token issued by MbunieEduHub. Regular EduHub
     * users become client portal accounts; administrators become staff admins.
     * Accounts that already exist here are matched by email and keep their type.
     */
    public function ssoLogin(Request $request): JsonResponse
    {
        $data = $request->validate(['token' => ['required', 'string', 'max:4096']]);
        $claims = SsoToken::verify($data['token'], 'mt');
        if (! $claims) {
            throw ValidationException::withMessages(['token' => 'This sign-in link is invalid or has expired.']);
        }
        if (! Cache::add('sso-used:'.hash('sha256', $claims['jti']), 1, 300)) {
            throw ValidationException::withMessages(['token' => 'This sign-in link has already been used.']);
        }

        $email = Str::lower(trim((string) $claims['sub']));
        $name = trim((string) ($claims['name'] ?: $email));
        $isAdmin = in_array($claims['role'], ['admin', 'super_admin'], true);
        $user = User::where('email', $email)->first();

        if ($user) {
            if (! $user->isActive() || (! $user->isStaff() && ! $user->isClient())) {
                abort(403, 'This account cannot sign in.');
            }
            if ($isAdmin && ! $user->isStaff()) {
                abort(403, 'This account cannot sign in to the dashboard.');
            }
        } elseif ($isAdmin) {
            $user = DB::transaction(function () use ($email, $name) {
                $role = Role::where('slug', 'system-administrator')->first();
                $user = User::create([
                    'name' => $name,
                    'email' => $email,
                    'password' => bin2hex(random_bytes(24)),
                    'status' => 'active',
                    'last_login_at' => now(),
                ]);
                $user->forceFill(['type' => 'staff', 'email_verified_at' => now()])->save();
                if ($role) {
                    $user->roles()->syncWithoutDetaching([$role->id]);
                }
                Employee::create([
                    'user_id' => $user->id,
                    'employee_no' => 'U-'.str_pad((string) $user->id, 5, '0', STR_PAD_LEFT),
                    'employment_status' => 'onboarding',
                ]);

                return $user;
            });
        } else {
            $user = DB::transaction(function () use ($email, $name) {
                $clientName = $name ?: $email;
                $baseName = $clientName;
                $counter = 2;
                while (Client::where('name', $clientName)->exists()) {
                    $clientName = $baseName.' ('.$counter++.')';
                }
                $client = Client::create([
                    'name' => $clientName,
                    'portal_enabled' => true,
                ]);
                $user = User::create([
                    'name' => $name,
                    'email' => $email,
                    'password' => bin2hex(random_bytes(24)),
                    'status' => 'active',
                    'last_login_at' => now(),
                ]);
                $user->forceFill([
                    'type' => 'client',
                    'client_id' => $client->id,
                    'email_verified_at' => now(),
                ])->save();

                return $user;
            });
        }

        Auth::guard('web')->login($user, false);
        $request->session()->regenerate();
        $request->session()->put('sso_login', true);
        $user->update(['last_login_at' => now()]);
        Audit::log('auth.sso_login', $user, ['issuer' => SsoToken::ISSUER, 'audience' => 'mt']);
        $payload = $this->payload($user->fresh());

        return response()->json(['user' => $payload, 'redirect' => $payload['redirect']]);
    }

    public function logout(Request $request): JsonResponse
    {
        $fromSso = (bool) $request->session()->get('sso_login', false);
        if ($user = $request->user()) {
            Audit::log('auth.logout', $user);
        }
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return response()->json(['logout_url' => $fromSso ? SsoLogout::url('/login') : null]);
    }
}
