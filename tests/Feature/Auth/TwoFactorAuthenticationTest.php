<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use App\Support\TwoFactorAuthentication;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PragmaRX\Google2FA\Google2FA;
use Tests\TestCase;

class TwoFactorAuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_cannot_open_account_security(): void
    {
        $this->get(route('account.security.show'))->assertRedirect(route('login'));
    }

    public function test_user_can_enable_two_factor_and_receives_recovery_codes(): void
    {
        $user = User::factory()->create();
        $workspace = $this->createWorkspaceFor($user);

        $this->actingAs($user)
            ->post(route('account.security.enable'))
            ->assertRedirect(route('account.security.show'));

        $secret = (string) session('two_factor.setup_secret');

        $this->assertNotSame('', $secret);

        $this->actingAs($user)
            ->get(route('account.security.show'))
            ->assertOk()
            ->assertSee('Pindai kode QR')
            ->assertSee($secret)
            ->assertSee('<svg', false);

        $this->actingAs($user)
            ->post(route('account.security.confirm'), [
                'code' => $this->currentCode($secret),
            ])
            ->assertRedirect(route('account.security.show'));

        $user->refresh();

        $this->assertTrue($user->hasEnabledTwoFactor());
        $this->assertNotNull($user->two_factor_confirmed_at);
        $this->assertCount(TwoFactorAuthentication::RECOVERY_CODE_COUNT, $user->twoFactorRecoveryCodes());
        $this->assertSame($secret, $user->two_factor_secret);
        $this->assertArrayNotHasKey('two_factor_secret', $user->toArray());
        $this->assertArrayNotHasKey('two_factor_recovery_codes', $user->toArray());
        $this->assertNotSame($secret, $user->getRawOriginal('two_factor_secret'));

        $this->assertDatabaseHas('audit_logs', [
            'workspace_id' => $workspace->id,
            'user_id' => $user->id,
            'action' => 'auth.two_factor_enabled',
        ]);
    }

    public function test_invalid_confirmation_code_does_not_activate_two_factor(): void
    {
        $user = User::factory()->create();
        $this->createWorkspaceFor($user);

        $this->actingAs($user)->post(route('account.security.enable'));

        $this->actingAs($user)
            ->from(route('account.security.show'))
            ->post(route('account.security.confirm'), ['code' => '000000'])
            ->assertRedirect(route('account.security.show'))
            ->assertSessionHasErrors('code');

        $this->assertFalse($user->refresh()->hasEnabledTwoFactor());
    }

    public function test_login_requires_a_valid_authenticator_code(): void
    {
        $user = User::factory()->create(['password' => 'rahasia123']);
        $this->createWorkspaceFor($user);
        $secret = $this->enableTwoFactor($user);

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'rahasia123',
        ])->assertRedirect(route('two-factor.login'));

        $this->assertGuest();

        $this->get(route('two-factor.login'))
            ->assertOk()
            ->assertSee('Verifikasi dua faktor');

        $this->post(route('two-factor.login.store'), ['code' => 'abcdef'])
            ->assertSessionHasErrors('code');

        $this->assertGuest();

        $this->post(route('two-factor.login.store'), [
            'code' => $this->currentCode($secret),
        ])->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($user);
    }

    public function test_recovery_code_can_be_used_once_to_complete_login(): void
    {
        $user = User::factory()->create(['password' => 'rahasia123']);
        $this->createWorkspaceFor($user);
        $this->enableTwoFactor($user, recoveryCodes: ['ABCDEFGHIJ', 'KLMNOPQRST']);

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'rahasia123',
        ]);

        $this->post(route('two-factor.login.store'), [
            'recovery_code' => 'abcdefghij',
        ])->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($user);
        $this->assertSame(['KLMNOPQRST'], $user->refresh()->twoFactorRecoveryCodes());
    }

    public function test_repeated_invalid_codes_are_rate_limited(): void
    {
        $user = User::factory()->create(['password' => 'rahasia123']);
        $this->createWorkspaceFor($user);
        $this->enableTwoFactor($user);

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'rahasia123',
        ]);

        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->post(route('two-factor.login.store'), ['code' => 'abcdef'])
                ->assertSessionHasErrors('code');
        }

        $response = $this->post(route('two-factor.login.store'), ['code' => 'abcdef']);

        $response->assertSessionHasErrors('code');
        $this->assertStringContainsString(
            'Terlalu banyak percobaan',
            (string) session('errors')->first('code'),
        );
        $this->assertGuest();
    }

    public function test_challenge_page_requires_a_pending_login(): void
    {
        $this->get(route('two-factor.login'))->assertRedirect(route('login'));
    }

    public function test_challenge_preserves_a_safe_redirect_and_rejects_an_open_redirect(): void
    {
        $user = User::factory()->create(['password' => 'rahasia123']);
        $this->createWorkspaceFor($user);
        $secret = $this->enableTwoFactor($user);

        $this->post('/login?redirect='.urlencode('/reports'), [
            'email' => $user->email,
            'password' => 'rahasia123',
        ])->assertRedirect(route('two-factor.login'));

        $this->post(route('two-factor.login.store'), [
            'code' => $this->currentCode($secret),
        ])->assertRedirect('/reports');

        $this->post('/logout');

        $this->post('/login?redirect='.urlencode('//evil.test/phishing'), [
            'email' => $user->email,
            'password' => 'rahasia123',
        ])->assertRedirect(route('two-factor.login'));

        $this->post(route('two-factor.login.store'), [
            'code' => $this->currentCode($secret),
        ])->assertRedirect(route('dashboard'));
    }

    public function test_user_can_regenerate_recovery_codes_with_the_current_password(): void
    {
        $user = User::factory()->create(['password' => 'rahasia123']);
        $this->createWorkspaceFor($user);
        $this->enableTwoFactor($user, recoveryCodes: ['ABCDEFGHIJ']);

        $this->actingAs($user)
            ->post(route('account.security.recovery-codes'), ['password' => 'salah'])
            ->assertSessionHasErrors('password');

        $this->actingAs($user)
            ->post(route('account.security.recovery-codes'), ['password' => 'rahasia123'])
            ->assertRedirect(route('account.security.show'));

        $codes = $user->refresh()->twoFactorRecoveryCodes();

        $this->assertCount(TwoFactorAuthentication::RECOVERY_CODE_COUNT, $codes);
        $this->assertNotContains('ABCDEFGHIJ', $codes);
    }

    public function test_user_can_disable_two_factor_with_the_current_password(): void
    {
        $user = User::factory()->create(['password' => 'rahasia123']);
        $workspace = $this->createWorkspaceFor($user);
        $this->enableTwoFactor($user);

        $this->actingAs($user)
            ->delete(route('account.security.disable'), ['password' => 'salah'])
            ->assertSessionHasErrors('password');

        $this->assertTrue($user->refresh()->hasEnabledTwoFactor());

        $this->actingAs($user)
            ->delete(route('account.security.disable'), ['password' => 'rahasia123'])
            ->assertRedirect(route('account.security.show'));

        $user->refresh();

        $this->assertFalse($user->hasEnabledTwoFactor());
        $this->assertNull($user->two_factor_secret);
        $this->assertNull($user->two_factor_recovery_codes);

        $this->assertDatabaseHas('audit_logs', [
            'workspace_id' => $workspace->id,
            'user_id' => $user->id,
            'action' => 'auth.two_factor_disabled',
        ]);
    }

    /**
     * @param  list<string>|null  $recoveryCodes
     */
    private function enableTwoFactor(User $user, ?array $recoveryCodes = null): string
    {
        $secret = app(Google2FA::class)->generateSecretKey();

        $user->forceFill([
            'two_factor_secret' => $secret,
            'two_factor_recovery_codes' => $recoveryCodes ?? app(TwoFactorAuthentication::class)->generateRecoveryCodes(),
            'two_factor_confirmed_at' => now(),
        ])->save();

        return $secret;
    }

    private function currentCode(string $secret): string
    {
        return (string) app(Google2FA::class)->getCurrentOtp($secret);
    }
}
