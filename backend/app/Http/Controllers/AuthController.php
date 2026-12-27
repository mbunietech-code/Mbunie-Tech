<?php

namespace App\Http\Controllers;

use App\Models\Invitation;
use App\Models\User;
use App\Support\Audit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function showLogin()
    {
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $data = $request->validate(['email' => ['required', 'email'], 'password' => ['required', 'string']]);

        if (! Auth::attempt($data + ['status' => 'active'], $request->boolean('remember'))) {
            Audit::log('auth.failed', null, ['email' => $data['email']]);
            throw ValidationException::withMessages(['email' => 'These details do not match an active account.']);
        }

        if (! $request->user()->isActive()) {
            Auth::logout();
            throw ValidationException::withMessages(['email' => 'These details do not match an active account.']);
        }

        $request->session()->regenerate();
        $request->user()->update(['last_login_at' => now()]);
        Audit::log('auth.login', $request->user());

        if ($request->user()->isClient()) {
            // Follow a remembered address only inside the portal.
            $intended = (string) $request->session()->pull('url.intended');

            return redirect(str_contains((string) parse_url($intended, PHP_URL_PATH), '/portal') ? $intended : route('portal.home'));
        }

        return redirect()->intended(route('dashboard'));
    }

    public function logout(Request $request)
    {
        Audit::log('auth.logout', $request->user());
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }

    public function showForgot()
    {
        return view('auth.forgot', ['mailConfigured' => self::mailConfigured()]);
    }

    public static function mailConfigured(): bool
    {
        return ! in_array(config('mail.default'), ['log', 'array', null], true);
    }

    public function sendReset(Request $request)
    {
        $request->validate(['email' => ['required', 'email']]);

        if (! self::mailConfigured()) {
            return back()->withErrors(['email' => 'Email is not configured. Ask your administrator to reset your access.']);
        }

        Password::sendResetLink($request->only('email'));

        // Same answer whether or not the address exists.
        return back()->with('status', 'If that address has an account, a reset link is on its way.');
    }

    public function showReset(Request $request, string $token)
    {
        return view('auth.reset', ['token' => $token, 'email' => $request->query('email')]);
    }

    public function reset(Request $request)
    {
        $request->validate([
            'token' => ['required'], 'email' => ['required', 'email'],
            'password' => ['required', 'confirmed', PasswordRule::min(10)->letters()->numbers()],
        ]);

        $status = Password::reset($request->only('email', 'password', 'password_confirmation', 'token'), function (User $user, string $password) {
            $user->forceFill(['password' => $password, 'remember_token' => Str::random(60)])->save();
            DB::table('sessions')->where('user_id', $user->id)->delete();
            Audit::log('auth.password_reset', $user);
        });

        return $status === Password::PASSWORD_RESET
            ? redirect()->route('login')->with('status', 'Password updated. Sign in with the new one.')
            : back()->withErrors(['email' => __($status)]);
    }

    public function showInvitation(string $token)
    {
        $invitation = Invitation::findUsable($token);

        return $invitation
            ? view('auth.invitation', ['token' => $token, 'user' => $invitation->user])
            : response()->view('auth.invitation-invalid', [], 410);
    }

    public function acceptInvitation(Request $request, string $token)
    {
        $request->validate(['password' => ['required', 'confirmed', PasswordRule::min(10)->letters()->numbers()]]);

        $user = DB::transaction(function () use ($request, $token) {
            $invitation = Invitation::findUsable($token);
            abort_unless($invitation !== null, 410);

            $invitation->update(['accepted_at' => now()]);
            $invitation->user->update(['password' => $request->input('password'), 'status' => 'active']);
            // The invitation was sent to this address.
            $invitation->user->forceFill(['email_verified_at' => now()])->save();

            return $invitation->user;
        });

        Auth::login($user);
        $request->session()->regenerate();
        Audit::log('auth.invitation_accepted', $user);

        return redirect()->route($user->isClient() ? 'portal.home' : 'dashboard')->with('status', 'Welcome. Your account is ready.');
    }
}
