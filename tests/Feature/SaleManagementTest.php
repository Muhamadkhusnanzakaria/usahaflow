<?php

namespace Tests\Feature;

use App\Enums\InvoiceStatus;
use App\Enums\StockMovementType;
use App\Enums\WorkspaceRole;
use App\Models\Client;
use App\Models\Invoice;
use App\Models\Product;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class SaleManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_can_record_a_sale_and_tracked_stock_is_deducted(): void
    {
        $owner = User::factory()->create();
        $workspace = $this->createWorkspaceFor($owner);
        $client = Client::factory()->create(['workspace_id' => $workspace->id]);
        $product = Product::factory()->withStock('10.000')->create([
            'workspace_id' => $workspace->id,
            'name' => 'Kopi Arabika',
            'unit' => 'pcs',
            'price' => '150000.00',
            'cost_price' => '90000.00',
        ]);

        $response = $this->actingAs($owner)->post(route('sales.store'), $this->payload([
            'client_id' => (string) $client->id,
            'tax_rate' => '11',
            'notes' => 'Pesanan pagi',
            'items' => [
                ['product_id' => (string) $product->id, 'quantity' => '2'],
            ],
        ]));

        $sale = Sale::withoutGlobalScopes()->latest('id')->firstOrFail();

        $response
            ->assertRedirect(route('sales.show', $sale))
            ->assertSessionHasNoErrors();

        $this->assertSame($workspace->id, $sale->workspace_id);
        $this->assertSame($client->id, $sale->client_id);
        $this->assertSame($owner->id, $sale->created_by);
        $this->assertSame(now()->toDateString(), $sale->sale_date->toDateString());
        $this->assertMatchesRegularExpression('/^SAL\/\d{6}\/0001$/', $sale->sale_number);
        $this->assertSame('300000.00', (string) $sale->subtotal);
        $this->assertSame('33000.00', (string) $sale->tax_amount);
        $this->assertSame('333000.00', (string) $sale->total);
        $this->assertSame('Pesanan pagi', $sale->notes);

        $item = $sale->items()->firstOrFail();

        $this->assertSame($product->id, $item->product_id);
        $this->assertSame('Kopi Arabika', $item->description);
        $this->assertSame('pcs', $item->unit);
        $this->assertSame('2.000', (string) $item->quantity);
        $this->assertSame('150000.00', (string) $item->unit_price);
        $this->assertSame('90000.00', (string) $item->cost_price);
        $this->assertSame('300000.00', (string) $item->line_total);

        $this->assertSame('8.000', (string) $product->fresh()->stock_quantity);

        $movement = StockMovement::withoutGlobalScopes()->latest('id')->firstOrFail();

        $this->assertSame(StockMovementType::Out, $movement->type);
        $this->assertSame('-2.000', (string) $movement->quantity);
        $this->assertSame('10.000', (string) $movement->stock_before);
        $this->assertSame('8.000', (string) $movement->stock_after);
        $this->assertSame($sale->getMorphClass(), $movement->reference_type);
        $this->assertSame($sale->id, $movement->reference_id);
        $this->assertSame($owner->id, $movement->created_by);

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'sale.created',
            'workspace_id' => $workspace->id,
            'subject_id' => $sale->id,
        ]);
    }

    public function test_sale_numbers_increment_per_workspace_and_restart_for_another_workspace(): void
    {
        $owner = User::factory()->create();
        $workspace = $this->createWorkspaceFor($owner);
        $client = Client::factory()->create(['workspace_id' => $workspace->id]);
        $product = Product::factory()->withStock('10.000')->create([
            'workspace_id' => $workspace->id,
            'price' => '1000.00',
        ]);

        foreach (['1', '2'] as $quantity) {
            $this->actingAs($owner)->post(route('sales.store'), $this->payload([
                'client_id' => (string) $client->id,
                'items' => [
                    ['product_id' => (string) $product->id, 'quantity' => $quantity],
                ],
            ]))->assertSessionHasNoErrors();
        }

        $numbers = Sale::withoutGlobalScopes()
            ->where('workspace_id', $workspace->id)
            ->orderBy('id')
            ->pluck('sale_number')
            ->all();

        $period = now()->format('Ym');

        $this->assertSame(['SAL/'.$period.'/0001', 'SAL/'.$period.'/0002'], $numbers);

        $otherOwner = User::factory()->create();
        $otherWorkspace = $this->createWorkspaceFor($otherOwner);
        $otherProduct = Product::factory()->withStock('5.000')->create([
            'workspace_id' => $otherWorkspace->id,
            'price' => '1000.00',
        ]);

        $this->actingAs($otherOwner)->post(route('sales.store'), $this->payload([
            'items' => [
                ['product_id' => (string) $otherProduct->id, 'quantity' => '1'],
            ],
        ]))->assertSessionHasNoErrors();

        $otherSale = Sale::withoutGlobalScopes()
            ->where('workspace_id', $otherWorkspace->id)
            ->firstOrFail();

        $this->assertSame('SAL/'.$period.'/0001', $otherSale->sale_number);
    }

    public function test_services_are_sold_without_moving_stock(): void
    {
        $owner = User::factory()->create();
        $workspace = $this->createWorkspaceFor($owner);
        $service = Product::factory()->service()->create([
            'workspace_id' => $workspace->id,
            'name' => 'Jasa desain',
            'unit' => 'paket',
            'price' => '500000.00',
        ]);

        $this->actingAs($owner)->post(route('sales.store'), $this->payload([
            'items' => [
                ['product_id' => (string) $service->id, 'quantity' => '3'],
            ],
        ]))->assertSessionHasNoErrors();

        $sale = Sale::withoutGlobalScopes()->latest('id')->firstOrFail();

        $this->assertSame('1500000.00', (string) $sale->subtotal);
        $this->assertSame('0.000', (string) $service->fresh()->stock_quantity);
        $this->assertSame(0, StockMovement::withoutGlobalScopes()->count());
    }

    public function test_sale_is_rejected_when_stock_is_insufficient_and_nothing_is_written(): void
    {
        $owner = User::factory()->create();
        $workspace = $this->createWorkspaceFor($owner);
        $product = Product::factory()->withStock('1.000')->create([
            'workspace_id' => $workspace->id,
            'price' => '1000.00',
        ]);

        $this->actingAs($owner)->post(route('sales.store'), $this->payload([
            'items' => [
                ['product_id' => (string) $product->id, 'quantity' => '2'],
            ],
        ]))->assertSessionHasErrors('quantity');

        $this->assertSame(0, Sale::withoutGlobalScopes()->count());
        $this->assertSame(0, SaleItem::query()->count());
        $this->assertSame(0, StockMovement::withoutGlobalScopes()->count());
        $this->assertSame('1.000', (string) $product->fresh()->stock_quantity);
    }

    public function test_duplicate_products_in_one_sale_are_rejected(): void
    {
        $owner = User::factory()->create();
        $workspace = $this->createWorkspaceFor($owner);
        $product = Product::factory()->withStock('10.000')->create([
            'workspace_id' => $workspace->id,
        ]);

        $this->actingAs($owner)->post(route('sales.store'), $this->payload([
            'items' => [
                ['product_id' => (string) $product->id, 'quantity' => '1'],
                ['product_id' => (string) $product->id, 'quantity' => '1'],
            ],
        ]))->assertSessionHasErrors();

        $this->assertSame(0, Sale::withoutGlobalScopes()->count());
        $this->assertSame('10.000', (string) $product->fresh()->stock_quantity);
    }

    public function test_inactive_products_and_products_from_another_workspace_are_rejected(): void
    {
        $owner = User::factory()->create();
        $workspace = $this->createWorkspaceFor($owner);

        $inactive = Product::factory()->withStock('5.000')->inactive()->create([
            'workspace_id' => $workspace->id,
        ]);

        $otherOwner = User::factory()->create();
        $foreignWorkspace = $this->createWorkspaceFor($otherOwner);
        $foreignProduct = Product::factory()->withStock('5.000')->create([
            'workspace_id' => $foreignWorkspace->id,
        ]);

        foreach ([$inactive, $foreignProduct] as $product) {
            $this->actingAs($owner)->post(route('sales.store'), $this->payload([
                'items' => [
                    ['product_id' => (string) $product->id, 'quantity' => '1'],
                ],
            ]))->assertSessionHasErrors('items.0.product_id');
        }

        $this->assertSame(0, Sale::withoutGlobalScopes()->where('workspace_id', $workspace->id)->count());
    }

    public function test_client_from_another_workspace_is_rejected(): void
    {
        $owner = User::factory()->create();
        $workspace = $this->createWorkspaceFor($owner);
        $product = Product::factory()->withStock('5.000')->create([
            'workspace_id' => $workspace->id,
        ]);

        $otherOwner = User::factory()->create();
        $foreignWorkspace = $this->createWorkspaceFor($otherOwner);
        $foreignClient = Client::factory()->create(['workspace_id' => $foreignWorkspace->id]);

        $this->actingAs($owner)->post(route('sales.store'), $this->payload([
            'client_id' => (string) $foreignClient->id,
            'items' => [
                ['product_id' => (string) $product->id, 'quantity' => '1'],
            ],
        ]))->assertSessionHasErrors('client_id');

        $this->assertSame(0, Sale::withoutGlobalScopes()->where('workspace_id', $workspace->id)->count());
    }

    public function test_invalid_quantities_are_rejected(): void
    {
        $owner = User::factory()->create();
        $workspace = $this->createWorkspaceFor($owner);
        $product = Product::factory()->withStock('10.000')->create([
            'workspace_id' => $workspace->id,
        ]);

        foreach (['0', '-1', '1.2345'] as $quantity) {
            $this->actingAs($owner)->post(route('sales.store'), $this->payload([
                'items' => [
                    ['product_id' => (string) $product->id, 'quantity' => $quantity],
                ],
            ]))->assertSessionHasErrors('items.0.quantity');
        }

        $this->assertSame(0, Sale::withoutGlobalScopes()->count());
        $this->assertSame('10.000', (string) $product->fresh()->stock_quantity);
    }

    public function test_sale_totals_use_exact_decimal_arithmetic(): void
    {
        $owner = User::factory()->create();
        $workspace = $this->createWorkspaceFor($owner);
        $product = Product::factory()->withStock('10.000')->create([
            'workspace_id' => $workspace->id,
            'price' => '123456.78',
        ]);

        $this->actingAs($owner)->post(route('sales.store'), $this->payload([
            'tax_rate' => '11',
            'items' => [
                ['product_id' => (string) $product->id, 'quantity' => '2.5'],
            ],
        ]))->assertSessionHasNoErrors();

        $sale = Sale::withoutGlobalScopes()->latest('id')->firstOrFail();

        $this->assertSame('308641.95', (string) $sale->subtotal);
        $this->assertSame('33950.61', (string) $sale->tax_amount);
        $this->assertSame('342592.56', (string) $sale->total);
        $this->assertSame('7.500', (string) $product->fresh()->stock_quantity);
    }

    public function test_future_sale_dates_and_tax_rates_above_100_are_rejected(): void
    {
        $owner = User::factory()->create();
        $workspace = $this->createWorkspaceFor($owner);
        $product = Product::factory()->withStock('5.000')->create([
            'workspace_id' => $workspace->id,
        ]);

        $this->actingAs($owner)->post(route('sales.store'), $this->payload([
            'sale_date' => Carbon::tomorrow()->toDateString(),
            'items' => [
                ['product_id' => (string) $product->id, 'quantity' => '1'],
            ],
        ]))->assertSessionHasErrors('sale_date');

        $this->actingAs($owner)->post(route('sales.store'), $this->payload([
            'tax_rate' => '150',
            'items' => [
                ['product_id' => (string) $product->id, 'quantity' => '1'],
            ],
        ]))->assertSessionHasErrors('tax_rate');

        $this->assertSame(0, Sale::withoutGlobalScopes()->count());
    }

    public function test_owner_can_generate_one_draft_invoice_from_a_sale(): void
    {
        $owner = User::factory()->create();
        $workspace = $this->createWorkspaceFor($owner);
        $client = Client::factory()->create(['workspace_id' => $workspace->id]);
        $product = Product::factory()->withStock('10.000')->create([
            'workspace_id' => $workspace->id,
            'name' => 'Kopi Arabika',
            'price' => '150000.00',
        ]);

        $this->actingAs($owner)->post(route('sales.store'), $this->payload([
            'client_id' => (string) $client->id,
            'tax_rate' => '11',
            'notes' => 'Pesanan pagi',
            'items' => [
                ['product_id' => (string) $product->id, 'quantity' => '2'],
            ],
        ]))->assertSessionHasNoErrors();

        $sale = Sale::withoutGlobalScopes()->latest('id')->firstOrFail();

        $this->actingAs($owner)
            ->post(route('sales.invoice', $sale))
            ->assertSessionHasNoErrors();

        $invoice = Invoice::withoutGlobalScopes()->latest('id')->firstOrFail();

        $this->assertSame(InvoiceStatus::Draft, $invoice->status);
        $this->assertSame($workspace->id, $invoice->workspace_id);
        $this->assertSame($client->id, $invoice->client_id);
        $this->assertNull($invoice->public_token);
        $this->assertSame('300000.00', (string) $invoice->subtotal);
        $this->assertSame('11.00', (string) $invoice->tax_rate);
        $this->assertSame('33000.00', (string) $invoice->tax_amount);
        $this->assertSame('333000.00', (string) $invoice->total);
        $this->assertStringContainsString('Dibuat dari penjualan '.$sale->sale_number, (string) $invoice->notes);

        $invoiceItem = $invoice->items()->firstOrFail();

        $this->assertSame('Kopi Arabika', $invoiceItem->description);
        $this->assertSame('2.000', (string) $invoiceItem->quantity);
        $this->assertSame('150000.00', (string) $invoiceItem->unit_price);

        $sale->refresh();

        $this->assertSame($invoice->id, $sale->invoice_id);
        $this->assertSame('8.000', (string) $product->fresh()->stock_quantity);
        $this->assertSame(1, StockMovement::withoutGlobalScopes()->count());

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'sale.invoiced',
            'workspace_id' => $workspace->id,
            'subject_id' => $sale->id,
        ]);

        $this->actingAs($owner)
            ->post(route('sales.invoice', $sale))
            ->assertForbidden();
    }

    public function test_invoice_generation_requires_a_client(): void
    {
        $owner = User::factory()->create();
        $workspace = $this->createWorkspaceFor($owner);
        $product = Product::factory()->withStock('5.000')->create([
            'workspace_id' => $workspace->id,
        ]);

        $this->actingAs($owner)->post(route('sales.store'), $this->payload([
            'items' => [
                ['product_id' => (string) $product->id, 'quantity' => '1'],
            ],
        ]))->assertSessionHasNoErrors();

        $sale = Sale::withoutGlobalScopes()->latest('id')->firstOrFail();

        $this->actingAs($owner)
            ->post(route('sales.invoice', $sale))
            ->assertSessionHasErrors('client_id');

        $this->assertSame(0, Invoice::withoutGlobalScopes()->count());
        $this->assertNull($sale->fresh()->invoice_id);
    }

    public function test_member_can_record_and_view_sales_but_cannot_generate_an_invoice(): void
    {
        $member = User::factory()->create();
        $workspace = $this->createWorkspaceFor($member, WorkspaceRole::Member);
        $client = Client::factory()->create(['workspace_id' => $workspace->id]);
        $product = Product::factory()->withStock('5.000')->create([
            'workspace_id' => $workspace->id,
            'price' => '1000.00',
        ]);

        $this->actingAs($member)->post(route('sales.store'), $this->payload([
            'client_id' => (string) $client->id,
            'items' => [
                ['product_id' => (string) $product->id, 'quantity' => '1'],
            ],
        ]))->assertSessionHasNoErrors();

        $sale = Sale::withoutGlobalScopes()->latest('id')->firstOrFail();

        $this->actingAs($member)
            ->get(route('sales.show', $sale))
            ->assertOk()
            ->assertSee($sale->sale_number);

        $this->actingAs($member)
            ->post(route('sales.invoice', $sale))
            ->assertForbidden();

        $this->assertSame(0, Invoice::withoutGlobalScopes()->count());
    }

    public function test_sale_pages_render_and_list_the_recorded_sale(): void
    {
        $owner = User::factory()->create();
        $workspace = $this->createWorkspaceFor($owner);
        $product = Product::factory()->withStock('5.000')->create([
            'workspace_id' => $workspace->id,
            'name' => 'Produk Tampil',
            'price' => '1000.00',
        ]);

        $this->actingAs($owner)
            ->get(route('sales.create'))
            ->assertOk()
            ->assertSee('Catat penjualan');

        $this->actingAs($owner)->post(route('sales.store'), $this->payload([
            'items' => [
                ['product_id' => (string) $product->id, 'quantity' => '1'],
            ],
        ]))->assertSessionHasNoErrors();

        $sale = Sale::withoutGlobalScopes()->latest('id')->firstOrFail();

        $this->actingAs($owner)
            ->get(route('sales.index'))
            ->assertOk()
            ->assertSee($sale->sale_number);

        $this->actingAs($owner)
            ->get(route('sales.show', $sale))
            ->assertOk()
            ->assertSee($sale->sale_number)
            ->assertSee('Produk Tampil')
            ->assertSee('Total');
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function payload(array $overrides = []): array
    {
        return [
            'client_id' => '',
            'sale_date' => now()->toDateString(),
            'tax_rate' => '',
            'notes' => '',
            'items' => [
                ['product_id' => '', 'quantity' => '1'],
            ],
            ...$overrides,
        ];
    }
}
