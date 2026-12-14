<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Client;
use App\Models\User;
use App\Support\Audit;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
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
            'email_verified_at' => now(),
        ])->save();

        Auth::guard('web')->login($user, false);
        $request->session()->regenerate();
        Audit::log('auth.registered', $user);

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

    public function logout(Request $request): Response
    {
        if ($user = $request->user()) {
            Audit::log('auth.logout', $user);
        }
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return response()->noContent();
    }
}
