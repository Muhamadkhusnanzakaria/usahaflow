<?php

namespace Tests\Feature;

use App\Enums\InvoiceStatus;
use App\Enums\WorkspaceRole;
use App\Mail\InvoiceMail;
use App\Models\AuditLog;
use App\Models\Client;
use App\Models\Invoice;
use App\Models\User;
use App\Models\Workspace;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Tests\TestCase;

class InvoiceSharingTest extends TestCase
{
    use RefreshDatabase;

    public function test_issuing_an_invoice_generates_a_public_token(): void
    {
        $user = User::factory()->create();
        $workspace = $this->createWorkspaceFor($user);
        $invoice = $this->draftInvoice($workspace);

        $this->actingAs($user)
            ->post(route('invoices.issue', $invoice))
            ->assertRedirect(route('invoices.show', $invoice));

        $reloaded = $this->reload($invoice);

        $this->assertSame(InvoiceStatus::Issued, $reloaded->status);
        $this->assertNotNull($reloaded->public_token);
        $this->assertSame(64, strlen($reloaded->public_token));
        $this->assertArrayNotHasKey('public_token', $reloaded->toArray());
    }

    public function test_issuing_keeps_an_existing_public_token(): void
    {
        $user = User::factory()->create();
        $workspace = $this->createWorkspaceFor($user);
        $invoice = $this->draftInvoice($workspace);
        $token = Str::random(64);

        $invoice->forceFill(['public_token' => $token])->save();

        $this->actingAs($user)->post(route('invoices.issue', $invoice))->assertRedirect();

        $this->assertSame($token, $this->reload($invoice)->public_token);
    }

    public function test_public_page_shows_an_issued_invoice_without_login(): void
    {
        $client = Client::factory()->create([
            'name' => 'PT Klien Publik',
            'email' => 'klien@example.test',
        ]);
        $invoice = $this->issuedInvoice($client);

        $this->get(route('invoices.public.show', ['token' => $invoice->public_token]))
            ->assertOk()
            ->assertSee($invoice->invoice_number)
            ->assertSee('PT Klien Publik')
            ->assertSee('Sisa tagihan')
            ->assertSee('Unduh PDF');
    }

    public function test_draft_invoice_is_never_publicly_accessible(): void
    {
        $client = Client::factory()->create();
        $invoice = $this->draftInvoice($client->workspace);
        $token = Str::random(64);

        $invoice->forceFill(['public_token' => $token])->save();

        $this->get(route('invoices.public.show', ['token' => $token]))->assertNotFound();
        $this->get(route('invoices.public.pdf', ['token' => $token]))->assertNotFound();
    }

    public function test_unknown_public_token_returns_not_found(): void
    {
        $this->get(route('invoices.public.show', ['token' => Str::random(64)]))->assertNotFound();
        $this->get(route('invoices.public.pdf', ['token' => Str::random(64)]))->assertNotFound();
    }

    public function test_public_page_only_reveals_the_linked_invoice(): void
    {
        $client = Client::factory()->create(['name' => 'Klien Satu']);
        $invoice = $this->issuedInvoice($client);

        $otherOwner = User::factory()->create();
        $otherWorkspace = $this->createWorkspaceFor($otherOwner);
        $otherClient = Client::factory()->create([
            'workspace_id' => $otherWorkspace->id,
            'name' => 'Klien Rahasia',
        ]);
        $otherInvoice = $this->issuedInvoice($otherClient);

        $this->get(route('invoices.public.show', ['token' => $invoice->public_token]))
            ->assertOk()
            ->assertSee($invoice->invoice_number)
            ->assertDontSee($otherInvoice->invoice_number)
            ->assertDontSee('Klien Rahasia');
    }

    public function test_public_pdf_downloads_for_an_issued_invoice(): void
    {
        $client = Client::factory()->create();
        $invoice = $this->issuedInvoice($client);

        $response = $this->get(route('invoices.public.pdf', ['token' => $invoice->public_token]));

        $response->assertOk();
        $response->assertHeader('content-type', 'application/pdf');
        $this->assertStringStartsWith('%PDF', (string) $response->getContent());
    }

    public function test_soft_deleted_invoice_public_link_returns_not_found(): void
    {
        $client = Client::factory()->create();
        $invoice = $this->issuedInvoice($client);
        $token = $invoice->public_token;

        $invoice->delete();

        $this->get(route('invoices.public.show', ['token' => $token]))->assertNotFound();
        $this->get(route('invoices.public.pdf', ['token' => $token]))->assertNotFound();
    }

    public function test_owner_can_email_an_issued_invoice_to_the_client(): void
    {
        Mail::fake();

        $user = User::factory()->create();
        $workspace = $this->createWorkspaceFor($user);
        $client = Client::factory()->create([
            'workspace_id' => $workspace->id,
            'email' => 'tagihan@example.test',
        ]);
        $invoice = $this->issuedInvoice($client);

        $this->actingAs($user)
            ->post(route('invoices.send', $invoice))
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        Mail::assertSent(InvoiceMail::class, function (InvoiceMail $mail) use ($invoice): bool {
            return $mail->invoice->is($invoice)
                && $mail->hasTo('tagihan@example.test');
        });

        $audit = AuditLog::query()
            ->where('action', 'invoice.sent')
            ->where('subject_id', $invoice->getKey())
            ->latest('id')
            ->firstOrFail();

        $this->assertSame($workspace->id, $audit->workspace_id);
        $this->assertSame('tagihan@example.test', $audit->properties['recipient']);
    }

    public function test_sending_accepts_an_explicit_email_when_the_snapshot_is_empty(): void
    {
        Mail::fake();

        $user = User::factory()->create();
        $workspace = $this->createWorkspaceFor($user);
        $client = Client::factory()->create(['workspace_id' => $workspace->id]);
        $invoice = $this->issuedInvoice($client);

        $invoice->forceFill(['client_email' => null])->save();

        $this->actingAs($user)
            ->post(route('invoices.send', $invoice), ['email' => 'baru@example.test'])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        Mail::assertSent(InvoiceMail::class, fn (InvoiceMail $mail): bool => $mail->hasTo('baru@example.test'));
    }

    public function test_sending_without_any_email_fails_cleanly(): void
    {
        Mail::fake();

        $user = User::factory()->create();
        $workspace = $this->createWorkspaceFor($user);
        $client = Client::factory()->create(['workspace_id' => $workspace->id]);
        $invoice = $this->issuedInvoice($client);

        $invoice->forceFill(['client_email' => null])->save();

        $this->actingAs($user)
            ->post(route('invoices.send', $invoice))
            ->assertRedirect()
            ->assertSessionHasErrors('email');

        Mail::assertNothingSent();
    }

    public function test_sending_a_legacy_invoice_creates_a_public_token(): void
    {
        Mail::fake();

        $user = User::factory()->create();
        $workspace = $this->createWorkspaceFor($user);
        $client = Client::factory()->create(['workspace_id' => $workspace->id]);
        $invoice = Invoice::factory()
            ->forClient($client)
            ->issued()
            ->withItems([['description' => 'Jasa', 'quantity' => '1', 'unit_price' => '100000.00']])
            ->create();

        $this->assertNull($invoice->public_token);

        $this->actingAs($user)->post(route('invoices.send', $invoice))->assertRedirect();

        $reloaded = $this->reload($invoice);

        $this->assertNotNull($reloaded->public_token);
        $this->assertSame(64, strlen($reloaded->public_token));
    }

    public function test_draft_invoice_cannot_be_sent(): void
    {
        Mail::fake();

        $user = User::factory()->create();
        $workspace = $this->createWorkspaceFor($user);
        $invoice = $this->draftInvoice($workspace);

        $invoice->forceFill(['public_token' => Str::random(64)])->save();

        $this->actingAs($user)
            ->post(route('invoices.send', $invoice))
            ->assertForbidden();

        Mail::assertNothingSent();
    }

    public function test_members_cannot_send_invoices(): void
    {
        Mail::fake();

        $owner = User::factory()->create();
        $workspace = $this->createWorkspaceFor($owner);
        $client = Client::factory()->create(['workspace_id' => $workspace->id]);
        $invoice = $this->issuedInvoice($client);

        $member = User::factory()->create(['current_workspace_id' => $workspace->id]);
        $this->attachToWorkspace($member, $workspace, WorkspaceRole::Member);

        $this->actingAs($member)
            ->post(route('invoices.send', $invoice))
            ->assertForbidden();

        Mail::assertNothingSent();
    }

    public function test_invoice_from_another_workspace_cannot_be_sent(): void
    {
        Mail::fake();

        $owner = User::factory()->create();
        $firstWorkspace = $this->createWorkspaceFor($owner);
        $client = Client::factory()->create(['workspace_id' => $firstWorkspace->id]);
        $invoice = $this->issuedInvoice($client);

        $intruder = User::factory()->create();
        $this->createWorkspaceFor($intruder);

        $this->actingAs($intruder)
            ->post(route('invoices.send', $invoice))
            ->assertNotFound();

        Mail::assertNothingSent();
    }

    private function draftInvoice(Workspace $workspace): Invoice
    {
        $client = Client::factory()->create(['workspace_id' => $workspace->id]);

        return Invoice::factory()
            ->forClient($client)
            ->withItems([['description' => 'Jasa desain', 'quantity' => '1', 'unit_price' => '250000.00']])
            ->create();
    }

    private function issuedInvoice(Client $client): Invoice
    {
        $invoice = Invoice::factory()
            ->forClient($client)
            ->issued()
            ->withItems([['description' => 'Jasa desain', 'quantity' => '1', 'unit_price' => '250000.00']])
            ->create();

        $invoice->ensurePublicToken();

        return $this->reload($invoice);
    }

    private function reload(Invoice $invoice): Invoice
    {
        return Invoice::query()->withoutGlobalScopes()->findOrFail($invoice->getKey());
    }
}
