<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Client;
use App\Models\Invoice;
use App\Models\User;
use App\Support\AuditTrail;
use App\Support\WorkspaceContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuditTrailTest extends TestCase
{
    use RefreshDatabase;

    public function test_recording_an_entry_stores_actor_workspace_and_properties(): void
    {
        $user = User::factory()->create();
        $workspace = $this->createWorkspaceFor($user);
        $client = Client::factory()->create(['workspace_id' => $workspace->id]);

        $invoice = Invoice::factory()->forClient($client)->create();

        $this->actingAs($user);

        $entry = AuditTrail::record('invoice.created', $invoice, [
            'total' => '1500000.00',
            'items_count' => 2,
        ]);

        $this->assertNotNull($entry);
        $this->assertDatabaseHas('audit_logs', [
            'id' => $entry->id,
            'workspace_id' => $workspace->id,
            'user_id' => $user->id,
            'action' => 'invoice.created',
            'subject_type' => $invoice->getMorphClass(),
            'subject_id' => $invoice->id,
        ]);

        $this->assertSame('1500000.00', $entry->properties['total']);
        $this->assertSame(2, $entry->properties['items_count']);
    }

    public function test_the_trail_is_append_only_and_queryable_per_subject(): void
    {
        $user = User::factory()->create();
        $workspace = $this->createWorkspaceFor($user);
        $client = Client::factory()->create(['workspace_id' => $workspace->id]);

        $first = Invoice::factory()->forClient($client)->create();
        $second = Invoice::factory()->forClient($client)->create();

        $this->actingAs($user);

        AuditTrail::record('invoice.created', $first, ['total' => '100000.00']);
        AuditTrail::record('invoice.issued', $first, ['issue_date' => '2026-11-19']);
        AuditTrail::record('invoice.created', $second, ['total' => '200000.00']);

        $entries = AuditTrail::queryFor($first)->orderBy('id')->get();

        $this->assertCount(2, $entries);
        $this->assertSame(['invoice.created', 'invoice.issued'], $entries->pluck('action')->all());
        $this->assertSame('100000.00', $entries[0]->properties['total']);

        $this->assertSame(3, AuditLog::query()->count());
    }

    public function test_query_for_works_without_an_active_workspace_context(): void
    {
        $owner = User::factory()->create();
        $workspace = $this->createWorkspaceFor($owner);
        $client = Client::factory()->create(['workspace_id' => $workspace->id]);

        $invoice = Invoice::factory()->forClient($client)->create();

        $this->actingAs($owner);
        AuditTrail::record('invoice.created', $invoice, ['total' => '50000.00']);

        app(WorkspaceContext::class)->forget();

        $this->assertSame(1, AuditTrail::queryFor($invoice)->count());
    }

    public function test_recording_without_a_workspace_returns_null(): void
    {
        app(WorkspaceContext::class)->forget();

        $entry = AuditTrail::record('system.probe', new User, ['note' => 'tanpa workspace']);

        $this->assertNull($entry);
        $this->assertDatabaseCount('audit_logs', 0);
    }
}
