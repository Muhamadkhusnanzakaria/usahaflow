<?php

namespace Tests\Feature\Auth;

use App\Enums\WorkspaceRole;
use App\Models\User;
use App\Models\Workspace;
use Illuminate\Auth\Events\Registered;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_screen_can_be_rendered(): void
    {
        $this->get('/register')
            ->assertOk()
            ->assertSee('Buat akun dan workspace')
            ->assertSee('Nama usaha');
    }

    public function test_registration_creates_a_workspace_with_owner_membership(): void
    {
        Event::fake([Registered::class]);

        $response = $this->post('/register', [
            'name' => 'Sinta Wijaya',
            'business_name' => 'Kopi Senja',
            'email' => 'sinta@usahaflow.test',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
        ]);

        $response->assertRedirect(route('verification.notice'));
        $response->assertSessionHas('workspace_id');

        $user = User::query()->where('email', 'sinta@usahaflow.test')->firstOrFail();
        $workspace = Workspace::query()->where('name', 'Kopi Senja')->firstOrFail();

        $this->assertAuthenticatedAs($user);
        $this->assertSame($workspace->id, $user->current_workspace_id);
        $this->assertSame($user->id, $workspace->owner_id);
        $this->assertSame('kopi-senja', $workspace->slug);
        $this->assertSame(WorkspaceRole::Owner, $user->membershipFor($workspace));
        $this->assertDatabaseHas('workspace_user', [
            'workspace_id' => $workspace->id,
            'user_id' => $user->id,
            'role' => WorkspaceRole::Owner->value,
        ]);

        Event::assertDispatched(Registered::class, fn (Registered $event): bool => $event->user->is($user));
    }

    public function test_registered_user_is_sent_to_email_verification_before_dashboard(): void
    {
        Event::fake([Registered::class]);

        $this->post('/register', [
            'name' => 'Sinta Wijaya',
            'business_name' => 'Kopi Senja',
            'email' => 'sinta@usahaflow.test',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
        ])->assertRedirect(route('verification.notice'));

        $this->get('/')->assertRedirect(route('verification.notice'));
    }

    public function test_registration_requires_all_required_fields(): void
    {
        $this->from('/register')
            ->post('/register', [])
            ->assertRedirect('/register')
            ->assertSessionHasErrors(['name', 'business_name', 'email', 'password']);
    }

    public function test_registration_rejects_duplicate_email(): void
    {
        User::factory()->create(['email' => 'sinta@usahaflow.test']);

        $this->from('/register')
            ->post('/register', [
                'name' => 'Sinta Wijaya',
                'business_name' => 'Kopi Senja',
                'email' => 'sinta@usahaflow.test',
                'password' => 'rahasia123',
                'password_confirmation' => 'rahasia123',
            ])
            ->assertRedirect('/register')
            ->assertSessionHasErrors(['email' => 'email sudah digunakan.']);
    }

    public function test_registration_rejects_password_mismatch_and_missing_number(): void
    {
        $this->from('/register')
            ->post('/register', [
                'name' => 'Sinta Wijaya',
                'business_name' => 'Kopi Senja',
                'email' => 'sinta@usahaflow.test',
                'password' => 'hanyahuruf',
                'password_confirmation' => 'berbeda',
            ])
            ->assertRedirect('/register')
            ->assertSessionHasErrors(['password']);
    }
}
