<?php

namespace App\Http\Controllers;

use App\Models\Workspace;
use App\Support\AuditTrail;
use App\Support\TwoFactorAuthentication;
use App\Support\WorkspaceContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Session;
use Illuminate\View\View;

/**
 * Personal two-factor settings. Every action requires an active workspace so
 * security changes can be written to that workspace's audit trail.
 */
class AccountSecurityController extends Controller
{
    public function show(Request $request, WorkspaceContext $context, TwoFactorAuthentication $twoFactor): View
    {
        $workspace = $this->workspace($context);
        $user = $request->user();

        $setupSecret = Session::get('two_factor.setup_secret');
        $setupSecret = is_string($setupSecret) && $setupSecret !== '' ? $setupSecret : null;

        return view('pages.account.security', [
            'workspace' => $workspace,
            'user' => $user,
            'enabled' => $user->hasEnabledTwoFactor(),
            'setupSecret' => $setupSecret,
            'qrCodeSvg' => $setupSecret !== null ? $twoFactor->qrCodeSvg($user, $setupSecret) : null,
            'recoveryCodes' => Session::get('two_factor_recovery_codes', []),
            'recoveryCodesRemaining' => count($user->twoFactorRecoveryCodes()),
        ]);
    }

    public function enable(Request $request, TwoFactorAuthentication $twoFactor): RedirectResponse
    {
        $user = $request->user();

        if ($user->hasEnabledTwoFactor()) {
            return back()->withErrors([
                'two_factor' => 'Autentikasi dua faktor sudah aktif.',
            ]);
        }

        Session::put('two_factor.setup_secret', $twoFactor->generateSecret());

        return redirect()
            ->route('account.security.show')
            ->with('status', 'Pindai kode QR dengan aplikasi autentikator, lalu masukkan kode 6 digit.');
    }

    public function confirm(Request $request, TwoFactorAuthentication $twoFactor): RedirectResponse
    {
        $request->validate([
            'code' => ['required', 'string', 'max:20'],
        ]);

        $user = $request->user();
        $secret = Session::get('two_factor.setup_secret');

        if (! is_string($secret) || $secret === '') {
            return redirect()
                ->route('account.security.show')
                ->withErrors(['code' => 'Sesi pengaturan kedaluwarsa. Mulai ulang aktivasi 2FA.']);
        }

        if (! $twoFactor->verifyCode($secret, (string) $request->input('code'))) {
            return back()->withErrors([
                'code' => 'Kode autentikasi tidak valid. Pastikan jam perangkat sudah benar.',
            ]);
        }

        $codes = $twoFactor->generateRecoveryCodes();

        $user->forceFill([
            'two_factor_secret' => $secret,
            'two_factor_recovery_codes' => $codes,
            'two_factor_confirmed_at' => now(),
        ])->save();

        Session::forget('two_factor.setup_secret');
        Session::flash('two_factor_recovery_codes', $codes);

        AuditTrail::record('auth.two_factor_enabled', $user, [
            'channel' => 'totp',
        ]);

        return redirect()
            ->route('account.security.show')
            ->with('status', 'Autentikasi dua faktor aktif. Simpan kode pemulihan di tempat aman.');
    }

    public function cancel(Request $request): RedirectResponse
    {
        Session::forget('two_factor.setup_secret');

        return redirect()
            ->route('account.security.show')
            ->with('status', 'Pengaturan autentikasi dua faktor dibatalkan.');
    }

    public function regenerateRecoveryCodes(Request $request, TwoFactorAuthentication $twoFactor): RedirectResponse
    {
        $request->validate([
            'password' => ['required', 'current_password'],
        ]);

        $user = $request->user();

        if (! $user->hasEnabledTwoFactor()) {
            return back()->withErrors(['password' => 'Aktifkan autentikasi dua faktor terlebih dahulu.']);
        }

        $codes = $twoFactor->generateRecoveryCodes();

        $user->forceFill([
            'two_factor_recovery_codes' => $codes,
        ])->save();

        Session::flash('two_factor_recovery_codes', $codes);

        AuditTrail::record('auth.two_factor_recovery_codes_regenerated', $user, [
            'count' => count($codes),
        ]);

        return redirect()
            ->route('account.security.show')
            ->with('status', 'Kode pemulihan baru dibuat. Kode lama tidak berlaku lagi.');
    }

    public function disable(Request $request): RedirectResponse
    {
        $request->validate([
            'password' => ['required', 'current_password'],
        ]);

        $user = $request->user();

        $user->forceFill([
            'two_factor_secret' => null,
            'two_factor_recovery_codes' => null,
            'two_factor_confirmed_at' => null,
        ])->save();

        Session::forget('two_factor.setup_secret');
        Session::forget('two_factor_recovery_codes');

        AuditTrail::record('auth.two_factor_disabled', $user, [
            'channel' => 'totp',
        ]);

        return redirect()
            ->route('account.security.show')
            ->with('status', 'Autentikasi dua faktor dinonaktifkan.');
    }

    private function workspace(WorkspaceContext $context): Workspace
    {
        $workspace = $context->current();

        abort_unless($workspace instanceof Workspace, 403);

        return $workspace;
    }
}
