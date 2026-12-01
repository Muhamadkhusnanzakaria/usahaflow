<?php

namespace Tests\Feature;

use App\Actions\AssignWorkspacePlan;
use App\Enums\BillingCycle;
use App\Enums\PlatformInvoiceStatus;
use App\Enums\SubscriptionRequestStatus;
use App\Enums\SubscriptionStatus;
use App\Models\Plan;
use App\Models\PlatformInvoice;
use App\Models\SubscriptionRequest;
use App\Models\User;
use App\Models\WorkspaceSubscription;
use App\Support\WorkspaceEntitlements;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PlatformAdminTest extends TestCase
{
    use RefreshDatabase;

    public function test_platform_panel_is_forbidden_for_regular_users(): void
    {
        $user = User::factory()->create();
        $this->createWorkspaceFor($user);

        $this->actingAs($user)->get(route('platform.dashboard'))->assertForbidden();
    }

    public function test_platform_admin_can_open_the_panel_and_any_workspace(): void
    {
        $admin = User::factory()->create(['is_platform_admin' => true]);
        $this->createWorkspaceFor($admin);

        $owner = User::factory()->create();
        $workspace = $this->createWorkspaceFor($owner, name: 'Workspace Klien');

        $this->actingAs($admin)->get(route('platform.dashboard'))->assertOk()->assertSee('Panel platform');
        $this->actingAs($admin)->get(route('platform.workspaces.index'))->assertOk()->assertSee('Workspace Klien');
        $this->actingAs($admin)
            ->get(route('platform.workspaces.show', $workspace))
            ->assertOk()
            ->assertSee('Ubah langganan');
    }

    public function test_platform_admin_can_activate_a_paid_plan_manually(): void
    {
        $admin = User::factory()->create(['is_platform_admin' => true]);
        $this->createWorkspaceFor($admin);

        $owner = User::factory()->create();
        $workspace = $this->createWorkspaceFor($owner);

        $pro = $this->plan('pro');
        $periodEnd = now()->addYear()->toDateString();

        $this->actingAs($admin)
            ->patch(route('platform.workspaces.subscription.update', $workspace), [
                'plan_id' => $pro->id,
                'billing_cycle' => BillingCycle::Yearly->value,
                'status' => SubscriptionStatus::Active->value,
                'period_end' => $periodEnd,
            ])
            ->assertRedirect(route('platform.workspaces.show', $workspace))
            ->assertSessionHasNoErrors();

        $subscription = $workspace->subscription()->with('plan')->firstOrFail();

        $this->assertSame($pro->id, $subscription->plan_id);
        $this->assertSame(BillingCycle::Yearly, $subscription->billing_cycle);
        $this->assertSame(SubscriptionStatus::Active, $subscription->status);
        $this->assertSame($periodEnd, $subscription->current_period_end->toDateString());
        $this->assertSame('pro', WorkspaceEntitlements::for($workspace)->plan()->code);
    }

    public function test_marking_a_platform_invoice_paid_extends_the_subscription_period(): void
    {
        $admin = User::factory()->create(['is_platform_admin' => true]);
        $this->createWorkspaceFor($admin);

        $owner = User::factory()->create();
        $workspace = $this->createWorkspaceFor($owner);

        app(AssignWorkspacePlan::class)->handle(
            $workspace,
            $this->plan('pro'),
            BillingCycle::Monthly,
            now()->addDay(),
        );

        $periodEnd = now()->addMonth()->toDateString();

        $this->actingAs($admin)
            ->post(route('platform.workspaces.invoices.store', $workspace), [
                'amount' => '99000',
                'issue_date' => now()->toDateString(),
                'due_date' => now()->addDays(7)->toDateString(),
                'period_start' => now()->toDateString(),
                'period_end' => $periodEnd,
                'notes' => 'Langganan Pro bulanan.',
            ])
            ->assertRedirect(route('platform.workspaces.show', $workspace))
            ->assertSessionHasNoErrors();

        $invoice = PlatformInvoice::query()->latest('id')->firstOrFail();

        $this->assertSame(PlatformInvoiceStatus::Issued, $invoice->status);
        $this->assertStringStartsWith('PLT/'.now()->format('Ym').'/', $invoice->number);
        $this->assertSame('99000.00', (string) $invoice->amount);

        $this->actingAs($admin)
            ->post(route('platform.invoices.paid', $invoice))
            ->assertRedirect();

        $invoice->refresh();
        $subscription = $workspace->subscription()->firstOrFail();

        $this->assertSame(PlatformInvoiceStatus::Paid, $invoice->status);
        $this->assertNotNull($invoice->paid_at);
        $this->assertSame($periodEnd, $subscription->current_period_end->toDateString());
        $this->assertSame(SubscriptionStatus::Active, $subscription->status);
    }

    public function test_approving_a_request_activates_the_requested_plan(): void
    {
        $admin = User::factory()->create(['is_platform_admin' => true]);
        $this->createWorkspaceFor($admin);

        $owner = User::factory()->create();
        $workspace = $this->createWorkspaceFor($owner);
        $pro = $this->plan('pro');

        $subscriptionRequest = SubscriptionRequest::factory()->create([
            'workspace_id' => $workspace->id,
            'user_id' => $owner->id,
            'requested_plan_id' => $pro->id,
            'billing_cycle' => BillingCycle::Yearly,
        ]);

        $this->actingAs($admin)
            ->post(route('platform.requests.approve', $subscriptionRequest), [
                'review_note' => 'Pembayaran diterima.',
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $subscriptionRequest->refresh();

        $this->assertSame(SubscriptionRequestStatus::Approved, $subscriptionRequest->status);
        $this->assertSame($admin->id, $subscriptionRequest->reviewed_by);
        $this->assertNotNull($subscriptionRequest->reviewed_at);
        $this->assertSame('pro', WorkspaceEntitlements::for($workspace)->plan()->code);
        $this->assertSame(BillingCycle::Yearly, $workspace->subscription()->firstOrFail()->billing_cycle);
    }

    public function test_sync_command_expires_paid_periods_that_have_ended(): void
    {
        $owner = User::factory()->create();
        $workspace = $this->createWorkspaceFor($owner);

        $subscription = WorkspaceSubscription::factory()->forPlan($this->plan('pro'))->create([
            'workspace_id' => $workspace->id,
            'status' => SubscriptionStatus::Active,
            'current_period_end' => now()->subDay(),
        ]);

        $this->artisan('subscriptions:sync')->assertSuccessful();

        $this->assertSame(SubscriptionStatus::Expired, $subscription->refresh()->status);

        // An expired paid plan loses its entitlements and falls back to free.
        $this->assertSame('free', WorkspaceEntitlements::for($workspace)->plan()->code);
    }

    private function plan(string $code): Plan
    {
        return Plan::query()->where('code', $code)->firstOrFail();
    }
}
