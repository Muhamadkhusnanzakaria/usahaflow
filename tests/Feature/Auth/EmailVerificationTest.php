<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Auth\Events\Verified;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class EmailVerificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_unverified_user_is_redirected_to_verification_notice(): void
    {
        $user = User::factory()->unverified()->create();
        $this->createWorkspaceFor($user);

        $this->actingAs($user)
            ->get('/')
            ->assertRedirect(route('verification.notice'));
    }

    public function test_verification_notice_renders_email_address(): void
    {
        $user = User::factory()->unverified()->create();

        $this->actingAs($user)
            ->get('/email/verify')
            ->assertOk()
            ->assertSee('Verifikasi email Anda')
            ->assertSee($user->email);
    }

    public function test_signed_verification_url_marks_email_as_verified(): void
    {
        Event::fake([Verified::class]);

        $user = User::factory()->unverified()->create();
        $this->createWorkspaceFor($user);

        $url = URL::temporarySignedRoute(
            'verification.verify',
            now()->addMinutes(60),
            ['id' => $user->id, 'hash' => sha1($user->email)],
        );

        $this->actingAs($user)
            ->get($url)
            ->assertRedirect(route('dashboard'))
            ->assertSessionHas('status', 'Email berhasil diverifikasi. Selamat datang di workspace Anda.');

        $this->assertNotNull($user->refresh()->email_verified_at);
        Event::assertDispatched(Verified::class, fn (Verified $event): bool => $event->user->is($user));
    }

    public function test_verification_url_with_wrong_hash_is_forbidden(): void
    {
        $user = User::factory()->unverified()->create();

        $url = URL::temporarySignedRoute(
            'verification.verify',
            now()->addMinutes(60),
            ['id' => $user->id, 'hash' => sha1('email-lain@usahaflow.test')],
        );

        $this->actingAs($user)
            ->get($url)
            ->assertForbidden();

        $this->assertNull($user->refresh()->email_verified_at);
    }

    public function test_verification_link_can_be_resent(): void
    {
        Notification::fake();

        $user = User::factory()->unverified()->create();

        $this->actingAs($user)
            ->from('/email/verify')
            ->post('/email/verification-notification')
            ->assertRedirect('/email/verify')
            ->assertSessionHas('status', 'Tautan verifikasi baru telah dikirim ke email Anda.');

        Notification::assertSentTo($user, VerifyEmail::class);
    }

    public function test_verified_user_is_redirected_from_notice_to_dashboard(): void
    {
        $user = User::factory()->create();
        $this->createWorkspaceFor($user);

        $this->actingAs($user)
            ->get('/email/verify')
            ->assertRedirect(route('dashboard'));
    }
}
