<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\SafeRedirect;
use App\Support\TwoFactorAuthentication;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Second step of login for users with confirmed TOTP. The user is not
 * authenticated until a valid authenticator or recovery code is supplied.
 */
class TwoFactorChallengeController extends Controller
{
    private const MAX_ATTEMPTS = 5;

    public function create(Request $request): View|RedirectResponse
    {
        if ($this->pendingUser($request) === null) {
            return redirect()->route('login');
        }

        return view('auth.two-factor-challenge', [
            'recovery' => $request->boolean('recovery'),
        ]);
    }

    public function store(Request $request, TwoFactorAuthentication $twoFactor): RedirectResponse
    {
        $user = $this->pendingUser($request);

        if ($user === null) {
            return redirect()->route('login');
        }

        $request->validate([
            'code' => ['nullable', 'string', 'max:20'],
            'recovery_code' => ['nullable', 'string', 'max:50'],
        ]);

        $throttleKey = 'two-factor|'.$user->getKey().'|'.$request->ip();

        if (RateLimiter::tooManyAttempts($throttleKey, self::MAX_ATTEMPTS)) {
            $seconds = RateLimiter::availableIn($throttleKey);

            throw ValidationException::withMessages([
                'code' => 'Terlalu banyak percobaan. Coba lagi dalam '.$seconds.' detik.',
            ]);
        }

        $recoveryCode = (string) $request->input('recovery_code', '');
        $code = (string) $request->input('code', '');

        $valid = filled($recoveryCode)
            ? $twoFactor->consumeRecoveryCode($user, $recoveryCode)
            : $twoFactor->verifyCode((string) $user->two_factor_secret, $code);

        if (! $valid) {
            RateLimiter::hit($throttleKey, 60);

            throw ValidationException::withMessages([
                'code' => filled($recoveryCode)
                    ? 'Kode pemulihan tidak valid atau sudah dipakai.'
                    : 'Kode autentikasi tidak valid.',
            ]);
        }

        RateLimiter::clear($throttleKey);

        $remember = (bool) $request->session()->pull('two_factor.remember', false);
        $redirect = $request->session()->pull('two_factor.redirect');

        $request->session()->forget('two_factor.user_id');
        $request->session()->forget('two_factor.redirect');

        Auth::login($user, $remember);

        $request->session()->regenerate();
        $request->session()->forget('workspace_id');

        $fallback = SafeRedirect::path($redirect, route('dashboard', absolute: false));

        return redirect()->intended($fallback);
    }

    public function cancel(Request $request): RedirectResponse
    {
        $request->session()->forget([
            'two_factor.user_id',
            'two_factor.remember',
            'two_factor.redirect',
        ]);

        return redirect()->route('login');
    }

    private function pendingUser(Request $request): ?User
    {
        $id = $request->session()->get('two_factor.user_id');

        if (! is_int($id) && ! is_string($id)) {
            return null;
        }

        $user = User::query()->find($id);

        if (! $user instanceof User || ! $user->hasEnabledTwoFactor()) {
            $request->session()->forget([
                'two_factor.user_id',
                'two_factor.remember',
                'two_factor.redirect',
            ]);

            return null;
        }

        return $user;
    }
}
