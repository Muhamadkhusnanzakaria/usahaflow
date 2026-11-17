<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

class PasswordResetTest extends TestCase
{
    use RefreshDatabase;

    public function test_password_reset_link_screen_can_be_rendered(): void
    {
        $this->get('/forgot-password')
            ->assertOk()
            ->assertSee('Atur ulang kata sandi');
    }

    public function test_password_reset_link_is_sent_to_registered_email(): void
    {
        Notification::fake();

        $user = User::factory()->create();

        $this->post('/forgot-password', ['email' => $user->email])
            ->assertSessionHasNoErrors()
            ->assertSessionHas('status', 'Tautan reset kata sandi telah dikirim ke email Anda.');

        Notification::assertSentTo($user, ResetPassword::class);
    }

    public function test_reset_link_is_sent_when_email_case_differs(): void
    {
        Notification::fake();

        $user = User::factory()->create(['email' => 'sinta@usahaflow.test']);

        $this->post('/forgot-password', ['email' => 'Sinta@UsahaFlow.Test'])
            ->assertSessionHasNoErrors()
            ->assertSessionHas('status', 'Tautan reset kata sandi telah dikirim ke email Anda.');

        Notification::assertSentTo($user, ResetPassword::class);
    }

    public function test_reset_screen_can_be_rendered_with_token(): void
    {
        $user = User::factory()->create();

        $this->get(route('password.reset', [
            'token' => 'token-uji',
            'email' => $user->email,
        ]))
            ->assertOk()
            ->assertSee('Buat kata sandi baru')
            ->assertSee($user->email);
    }

    public function test_password_can_be_reset_with_a_valid_token(): void
    {
        Event::fake([PasswordReset::class]);

        $user = User::factory()->create(['password' => 'lama12345']);
        $token = Password::broker()->createToken($user);

        $this->post('/reset-password', [
            'token' => $token,
            'email' => $user->email,
            'password' => 'baru12345',
            'password_confirmation' => 'baru12345',
        ])
            ->assertRedirect(route('login'))
            ->assertSessionHas('status', 'Kata sandi berhasil diatur ulang.');

        $this->assertTrue(Hash::check('baru12345', $user->refresh()->password));
        Event::assertDispatched(PasswordReset::class, fn (PasswordReset $event): bool => $event->user->is($user));
    }

    public function test_password_is_not_reset_with_an_invalid_token(): void
    {
        $user = User::factory()->create(['password' => 'lama12345']);

        $this->from('/reset-password')
            ->post('/reset-password', [
                'token' => 'token-palsu',
                'email' => $user->email,
                'password' => 'baru12345',
                'password_confirmation' => 'baru12345',
            ])
            ->assertRedirect('/reset-password')
            ->assertSessionHasErrors('email');

        $this->assertTrue(Hash::check('lama12345', $user->refresh()->password));
    }
}
