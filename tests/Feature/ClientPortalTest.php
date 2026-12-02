<?php

namespace Tests\Feature;

use App\Enums\WorkspaceRole;
use App\Models\AuditLog;
use App\Models\Client;
use App\Models\Invoice;
use App\Models\User;
use App\Models\Workspace;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class ClientPortalTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_can_enable_the_client_portal(): void
    {
        $user = User::factory()->create();
        $workspace = $this->createWorkspaceFor($user);
        $client = $this->client($workspace);

        $this->actingAs($user)
            ->post(route('clients.portal.enable', $client))
            ->assertRedirect(route('clients.show', $client))
            ->assertSessionHas('status');

        $reloaded = $this->reload($client);

        $this->assertNotNull($reloaded->portal_token);
        $this->assertSame(64, strlen($reloaded->portal_token));
        $this->assertArrayNotHasKey('portal_token', $reloaded->toArray());

        $audit = AuditLog::query()
            ->where('action', 'client.portal_enabled')
            ->where('subject_id', $client->getKey())
            ->firstOrFail();

        $this->assertSame($workspace->id, $audit->workspace_id);
        $this->assertSame($user->id, $audit->user_id);
    }

    public function test_enabling_the_portal_twice_keeps_the_same_token(): void
    {
        $user = User::factory()->create();
        $workspace = $this->createWorkspaceFor($user);
        $client = $this->client($workspace);

        $this->actingAs($user)->post(route('clients.portal.enable', $client))->assertRedirect();
        $firstToken = $this->reload($client)->portal_token;

        $this->actingAs($user)->post(route('clients.portal.enable', $client))->assertRedirect();

        $this->assertSame($firstToken, $this->reload($client)->portal_token);
        $this->assertSame(1, AuditLog::query()->where('action', 'client.portal_enabled')->count());
    }

    public function test_owner_can_rotate_the_portal_token(): void
    {
        $user = User::factory()->create();
        $workspace = $this->createWorkspaceFor($user);
        $client = $this->client($workspace);

        $this->actingAs($user)->post(route('clients.portal.enable', $client))->assertRedirect();
        $oldToken = $this->reload($client)->portal_token;

        $this->actingAs($user)
            ->post(route('clients.portal.rotate', $client))
            ->assertRedirect(route('clients.show', $client));

        $newToken = $this->reload($client)->portal_token;

        $this->assertNotSame($oldToken, $newToken);
        $this->assertSame(64, strlen($newToken));
        $this->get(route('portal.public.show', ['token' => $oldToken]))->assertNotFound();
        $this->get(route('portal.public.show', ['token' => $newToken]))->assertOk();
    }

    public function test_members_cannot_enable_or_rotate_the_portal(): void
    {
        $owner = User::factory()->create();
        $workspace = $this->createWorkspaceFor($owner);
        $client = $this->client($workspace);

        $member = User::factory()->create(['current_workspace_id' => $workspace->id]);
        $this->attachToWorkspace($member, $workspace, WorkspaceRole::Member);

        $this->actingAs($member)
            ->post(route('clients.portal.enable', $client))
            ->assertForbidden();

        $this->assertNull($this->reload($client)->portal_token);

        $this->actingAs($owner)->post(route('clients.portal.enable', $client))->assertRedirect();

        $this->actingAs($member)
            ->post(route('clients.portal.rotate', $client))
            ->assertForbidden();
    }

    public function test_client_from_another_workspace_cannot_be_shared(): void
    {
        $owner = User::factory()->create();
        $workspace = $this->createWorkspaceFor($owner);
        $client = $this->client($workspace);

        $intruder = User::factory()->create();
        $this->createWorkspaceFor($intruder);

        $this->actingAs($intruder)
            ->post(route('clients.portal.enable', $client))
            ->assertNotFound();

        $this->assertNull($this->reload($client)->portal_token);
    }

    public function test_portal_lists_issued_invoices_without_login(): void
    {
        $workspace = $this->workspace();
        $client = $this->client($workspace, ['name' => 'PT Klien Portal']);
        $client->ensurePortalToken();

        $issued = $this->invoice($client);
        $partial = $this->invoice($client, '100000.00');
        $paid = $this->invoice($client, '250000.00');

        $this->get(route('portal.public.show', ['token' => $client->portal_token]))
            ->assertOk()
            ->assertSee('PT Klien Portal')
            ->assertSee($workspace->name)
            ->assertSee($issued->invoice_number)
            ->assertSee($partial->invoice_number)
            ->assertSee($paid->invoice_number)
            ->assertSee('Lihat invoice')
            ->assertSee('Sisa tagihan');
    }

    public function test_portal_excludes_draft_invoices(): void
    {
        $workspace = $this->workspace();
        $client = $this->client($workspace);
        $client->ensurePortalToken();

        $draft = Invoice::factory()
            ->forClient($client)
            ->withItems([['description' => 'Jasa', 'quantity' => '1', 'unit_price' => '250000.00']])
            ->create();
        $draft->forceFill(['public_token' => Str::random(64)])->save();

        $this->get(route('portal.public.show', ['token' => $client->portal_token]))
            ->assertOk()
            ->assertDontSee($draft->invoice_number);
    }

    public function test_portal_excludes_soft_deleted_invoices(): void
    {
        $workspace = $this->workspace();
        $client = $this->client($workspace);
        $client->ensurePortalToken();

        $invoice = $this->invoice($client);
        $invoice->delete();

        $this->get(route('portal.public.show', ['token' => $client->portal_token]))
            ->assertOk()
            ->assertDontSee($invoice->invoice_number);
    }

    public function test_portal_excludes_invoices_without_a_public_token(): void
    {
        $workspace = $this->workspace();
        $client = $this->client($workspace);
        $client->ensurePortalToken();

        $legacy = Invoice::factory()
            ->forClient($client)
            ->issued()
            ->withItems([['description' => 'Jasa', 'quantity' => '1', 'unit_price' => '250000.00']])
            ->create();

        $this->assertNull($legacy->public_token);

        $this->get(route('portal.public.show', ['token' => $client->portal_token]))
            ->assertOk()
            ->assertDontSee($legacy->invoice_number);
    }

    public function test_portal_only_shows_the_linked_clients_invoices(): void
    {
        $workspace = $this->workspace();
        $client = $this->client($workspace, ['name' => 'Klien Pertama']);
        $otherClient = $this->client($workspace, ['name' => 'Klien Kedua']);
        $client->ensurePortalToken();

        $invoice = $this->invoice($client);
        $otherInvoice = $this->invoice($otherClient);

        $this->get(route('portal.public.show', ['token' => $client->portal_token]))
            ->assertOk()
            ->assertSee($invoice->invoice_number)
            ->assertDontSee($otherInvoice->invoice_number)
            ->assertDontSee('Klien Kedua');
    }

    public function test_portal_does_not_reveal_another_workspaces_invoices(): void
    {
        $workspace = $this->workspace();
        $client = $this->client($workspace);
        $client->ensurePortalToken();

        $otherWorkspace = $this->workspace();
        $otherClient = $this->client($otherWorkspace, ['name' => 'Klien Rahasia']);
        $otherInvoice = $this->invoice($otherClient);

        $this->get(route('portal.public.show', ['token' => $client->portal_token]))
            ->assertOk()
            ->assertDontSee($otherInvoice->invoice_number)
            ->assertDontSee('Klien Rahasia');
    }

    public function test_unknown_portal_token_returns_not_found(): void
    {
        $this->get(route('portal.public.show', ['token' => Str::random(64)]))->assertNotFound();
    }

    public function test_portal_without_invoices_shows_an_empty_state(): void
    {
        $workspace = $this->workspace();
        $client = $this->client($workspace);
        $client->ensurePortalToken();

        $this->get(route('portal.public.show', ['token' => $client->portal_token]))
            ->assertOk()
            ->assertSee('Belum ada invoice');
    }

    public function test_portal_sets_private_security_headers(): void
    {
        $workspace = $this->workspace();
        $client = $this->client($workspace);
        $client->ensurePortalToken();

        $this->get(route('portal.public.show', ['token' => $client->portal_token]))
            ->assertOk()
            ->assertHeader('Cache-Control', 'no-store, private')
            ->assertHeader('Referrer-Policy', 'no-referrer')
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow');
    }

    private function workspace(): Workspace
    {
        return $this->createWorkspaceFor(User::factory()->create());
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function client(Workspace $workspace, array $overrides = []): Client
    {
        return Client::factory()->create(array_merge([
            'workspace_id' => $workspace->id,
        ], $overrides));
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function invoice(Client $client, ?string $paidAmount = null, array $overrides = []): Invoice
    {
        $factory = Invoice::factory()
            ->forClient($client)
            ->withItems([['description' => 'Jasa', 'quantity' => '1', 'unit_price' => '250000.00']]);

        $factory = $paidAmount === null
            ? $factory->issued()
            : $factory->paid($paidAmount);

        $invoice = $factory->create($overrides);
        $invoice->ensurePublicToken();

        return $this->reloadInvoice($invoice);
    }

    private function reload(Client $client): Client
    {
        return Client::query()->withoutGlobalScopes()->findOrFail($client->getKey());
    }

    private function reloadInvoice(Invoice $invoice): Invoice
    {
        return Invoice::query()->withoutGlobalScopes()->findOrFail($invoice->getKey());
    }
}
