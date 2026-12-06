<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Support\SafeRedirect;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AuthenticatedSessionController extends Controller
{
    /**
     * Display the login form.
     */
    public function create(): View
    {
        return view('auth.login');
    }

    /**
     * Authenticate the user and start a fresh session.
     */
    public function store(LoginRequest $request): RedirectResponse
    {
        $user = $request->authenticate();

        $request->session()->regenerate();
        $request->session()->forget('workspace_id');

        if ($user->hasEnabledTwoFactor()) {
            $request->session()->put('two_factor.user_id', $user->getKey());
            $request->session()->put('two_factor.remember', $request->boolean('remember'));
            $request->session()->put(
                'two_factor.redirect',
                SafeRedirect::path($request->query('redirect'), ''),
            );

            return redirect()->route('two-factor.login');
        }

        Auth::login($user, $request->boolean('remember'));

        $fallback = SafeRedirect::path($request->query('redirect'), route('dashboard', absolute: false));

        return redirect()->intended($fallback);
    }

    /**
     * End the authenticated session.
     */
    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('status', 'Anda telah keluar dari UsahaFlow.');
    }
}
