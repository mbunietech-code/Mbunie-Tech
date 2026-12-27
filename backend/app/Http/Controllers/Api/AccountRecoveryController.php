<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Notifications\VerifyEmail;
use App\Support\Audit;
use App\Support\Mailer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Illuminate\Validation\ValidationException;

/** Forgot password and email confirmation. Replies never reveal whether an address has an account. */
class AccountRecoveryController extends Controller
{
    private const UNAVAILABLE = 'Email is not set up on this site yet. Please contact us to recover your account.';

    public function forgot(Request $request): JsonResponse
    {
        $data = $request->validate(['email' => ['required', 'email', 'max:190']]);
        abort_unless(Mailer::configured(), 503, self::UNAVAILABLE);

        Mailer::attempt(fn () => Password::sendResetLink(['email' => Str::lower(trim($data['email'])), 'status' => 'active']));

        return response()->json(['message' => 'If that address has an account, a reset link is on its way.']);
    }

    public function reset(Request $request): JsonResponse
    {
        $data = $request->validate([
            'token' => ['required', 'string'],
            'email' => ['required', 'email', 'max:190'],
            'password' => ['required', 'string', 'max:200', 'confirmed', PasswordRule::min(10)->letters()->numbers()],
        ]);
        $data['email'] = Str::lower(trim($data['email']));

        $status = Password::reset($data + ['password_confirmation' => $request->input('password_confirmation'), 'status' => 'active'], function (User $user, string $password) {
            $user->forceFill([
                'password' => $password,
                'remember_token' => Str::random(60),
                // Opening the emailed link proves the address is theirs.
                'email_verified_at' => $user->email_verified_at ?? now(),
            ])->save();
            DB::table('sessions')->where('user_id', $user->id)->delete();
            Audit::log('auth.password_reset', $user);
        });

        if ($status !== Password::PASSWORD_RESET) {
            throw ValidationException::withMessages(['email' => 'This reset link is invalid or has expired. Ask for a new one.']);
        }

        return response()->json(['message' => 'Password updated. Sign in with the new one.']);
    }

    public function verify(Request $request, int $id, string $hash): RedirectResponse
    {
        $user = User::findOrFail($id);
        abort_unless(hash_equals(sha1($user->getEmailForVerification()), $hash), 403);

        if (! $user->hasVerifiedEmail()) {
            $user->markEmailAsVerified();
            Audit::log('auth.email_verified', $user);
        }

        return redirect()->away(rtrim(config('site.url'), '/').'/login?verified=1');
    }

    public function resend(Request $request): JsonResponse
    {
        $data = $request->validate(['email' => ['required', 'email', 'max:190']]);
        abort_unless(Mailer::configured(), 503, self::UNAVAILABLE);

        $user = User::where('email', Str::lower(trim($data['email'])))->where('type', 'client')->whereNull('email_verified_at')->first();
        if ($user) {
            Mailer::attempt(fn () => $user->notify(new VerifyEmail));
        }

        return response()->json(['message' => 'If that address is waiting to be confirmed, a new link is on its way.']);
    }
}
