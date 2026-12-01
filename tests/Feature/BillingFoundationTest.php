<?php

namespace Tests\Feature;

use App\Actions\AssignWorkspacePlan;
use App\Enums\BillingCycle;
use App\Enums\SubscriptionRequestStatus;
use App\Enums\SubscriptionStatus;
use App\Enums\WorkspaceRole;
use App\Models\Client;
use App\Models\Invoice;
use App\Models\Plan;
use App\Models\SubscriptionRequest;
use App\Models\User;
use App\Models\Workspace;
use App\Support\WorkspaceEntitlements;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BillingFoundationTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_provisions_a_free_subscription_for_the_first_workspace(): void
    {
        $this->post(route('register.store'), [
            'name' => 'Sari Wulandari',
            'business_name' => 'Studio Sari',
            'email' => 'sari@example.test',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
        ])->assertRedirect(route('verification.notice'));

        $workspace = Workspace::query()->where('name', 'Studio Sari')->firstOrFail();
        $subscription = $workspace->subscription()->with('plan')->firstOrFail();

        $this->assertSame('free', $subscription->plan->code);
        $this->assertSame(SubscriptionStatus::Active, $subscription->status);
        $this->assertSame(BillingCycle::Monthly, $subscription->billing_cycle);
        $this->assertNull($subscription->current_period_end);
    }

    public function test_a_workspace_without_a_subscription_falls_back_to_the_free_plan(): void
    {
        $user = User::factory()->create();
        $workspace = $this->createWorkspaceFor($user);

        $this->assertNull($workspace->subscription);

        $this->actingAs($user)->get(route('dashboard'))->assertOk();

        $this->assertDatabaseHas('workspace_subscriptions', [
            'workspace_id' => $workspace->id,
            'plan_id' => $this->plan('free')->id,
            'status' => SubscriptionStatus::Active->value,
        ]);
    }

    public function test_free_plan_rejects_the_sixth_client_until_upgraded(): void
    {
        $user = User::factory()->create();
        $workspace = $this->createWorkspaceFor($user);

        Client::factory()->count(5)->create(['workspace_id' => $workspace->id]);

        $payload = [
            'name' => 'Klien Keenam',
            'client_type' => 'individual',
            'email' => 'keenam@example.test',
        ];

        $this->actingAs($user)
            ->post(route('clients.store'), $payload)
            ->assertSessionHasErrors('plan_limit');

        $this->assertSame(5, $workspace->clients()->withoutGlobalScopes()->count());

        app(AssignWorkspacePlan::class)->handle($workspace, $this->plan('pro'), BillingCycle::Monthly);

        $this->actingAs($user)
            ->post(route('clients.store'), $payload)
            ->assertSessionHasNoErrors();

        $this->assertSame(6, $workspace->clients()->withoutGlobalScopes()->count());
    }

    public function test_free_plan_rejects_invoices_beyond_the_monthly_limit(): void
    {
        $user = User::factory()->create();
        $workspace = $this->createWorkspaceFor($user);
        $client = Client::factory()->create(['workspace_id' => $workspace->id]);

        Invoice::factory()
            ->forClient($client)
            ->count(10)
            ->withItems([['quantity' => '1', 'unit_price' => '100000.00']])
            ->create();

        $this->actingAs($user)
            ->post(route('invoices.store'), [
                'client_id' => $client->id,
                'items' => [
                    ['description' => 'Jasa tambahan', 'quantity' => '1', 'unit_price' => '250000.00'],
                ],
            ])
            ->assertSessionHasErrors('plan_limit');

        $this->assertSame(10, $workspace->invoices()->withoutGlobalScopes()->count());
    }

    public function test_owner_can_view_billing_and_request_a_plan_change(): void
    {
        $user = User::factory()->create();
        $workspace = $this->createWorkspaceFor($user);

        $this->actingAs($user)
            ->get(route('billing.show'))
            ->assertOk()
            ->assertSee('Paket &amp; tagihan', false)
            ->assertSee('Gratis')
            ->assertSee('Pemakaian');

        $pro = $this->plan('pro');

        $this->actingAs($user)
            ->post(route('billing.request'), [
                'requested_plan_id' => $pro->id,
                'billing_cycle' => BillingCycle::Yearly->value,
                'note' => 'Mohon invoice tahunan.',
            ])
            ->assertRedirect(route('billing.show'))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('subscription_requests', [
            'workspace_id' => $workspace->id,
            'user_id' => $user->id,
            'requested_plan_id' => $pro->id,
            'billing_cycle' => BillingCycle::Yearly->value,
            'status' => SubscriptionRequestStatus::Pending->value,
        ]);
    }

    public function test_member_cannot_request_a_plan_change(): void
    {
        $owner = User::factory()->create();
        $member = User::factory()->create();
        $workspace = $this->createWorkspaceFor($owner);
        $this->attachToWorkspace($member, $workspace, WorkspaceRole::Member);

        $pro = $this->plan('pro');

        $this->actingAs($member)
            ->post(route('billing.request'), [
                'requested_plan_id' => $pro->id,
                'billing_cycle' => BillingCycle::Monthly->value,
            ])
            ->assertForbidden();

        $this->assertSame(0, SubscriptionRequest::query()->count());
    }

    public function test_a_second_request_is_rejected_while_one_is_pending(): void
    {
        $user = User::factory()->create();
        $workspace = $this->createWorkspaceFor($user);
        $pro = $this->plan('pro');

        SubscriptionRequest::factory()->create([
            'workspace_id' => $workspace->id,
            'user_id' => $user->id,
            'requested_plan_id' => $pro->id,
        ]);

        $this->actingAs($user)
            ->post(route('billing.request'), [
                'requested_plan_id' => $pro->id,
                'billing_cycle' => BillingCycle::Monthly->value,
            ])
            ->assertSessionHasErrors('requested_plan_id');

        $this->assertSame(1, SubscriptionRequest::query()->count());
    }

    public function test_entitlements_use_the_paid_plan_cycle_and_limits(): void
    {
        $user = User::factory()->create();
        $workspace = $this->createWorkspaceFor($user);

        app(AssignWorkspacePlan::class)->handle($workspace, $this->plan('pro'), BillingCycle::Yearly);

        $subscription = $workspace->subscription()->firstOrFail();
        $entitlements = WorkspaceEntitlements::for($workspace);

        $this->assertSame('pro', $entitlements->plan()->code);
        $this->assertSame(SubscriptionStatus::Active, $subscription->status);
        $this->assertTrue($subscription->current_period_end->isFuture());
        $this->assertNull($entitlements->limit('clients'));
        $this->assertSame(10, $entitlements->limit('members'));
        $this->assertTrue($entitlements->isWithinLimit('clients'));
    }

    private function plan(string $code): Plan
    {
        return Plan::query()->where('code', $code)->firstOrFail();
    }
}
