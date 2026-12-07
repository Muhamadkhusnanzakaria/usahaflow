<?php

namespace Tests\Feature;

use App\Enums\StockMovementType;
use App\Enums\WorkspaceRole;
use App\Models\Client;
use App\Models\Product;
use App\Models\Sale;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SaleVoidTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_can_void_an_uninvoiced_sale_and_tracked_stock_is_restored(): void
    {
        $owner = User::factory()->create();
        $workspace = $this->createWorkspaceFor($owner);
        $product = Product::factory()->withStock('10.000')->create([
            'workspace_id' => $workspace->id,
            'name' => 'Kopi Arabika',
            'unit' => 'pcs',
            'price' => '100000.00',
        ]);

        $sale = $this->recordSale($owner, $product, '3');
        $saleNumber = $sale->sale_number;

        $this->assertSame('7.000', (string) $product->fresh()->stock_quantity);

        $response = $this->actingAs($owner)->post(route('sales.void', $sale), [
            'reason' => 'Salah input produk',
        ]);

        $response
            ->assertRedirect(route('sales.show', $sale))
            ->assertSessionHasNoErrors();

        $sale->refresh();

        $this->assertTrue($sale->isVoided());
        $this->assertSame($owner->id, $sale->voided_by);
        $this->assertSame('Salah input produk', $sale->void_reason);
        $this->assertSame($saleNumber, $sale->sale_number);
        $this->assertSame('300000.00', (string) $sale->total);
        $this->assertSame('10.000', (string) $product->fresh()->stock_quantity);

        $movement = StockMovement::withoutGlobalScopes()->latest('id')->firstOrFail();

        $this->assertSame(StockMovementType::In, $movement->type);
        $this->assertSame('3.000', (string) $movement->quantity);
        $this->assertSame('7.000', (string) $movement->stock_before);
        $this->assertSame('10.000', (string) $movement->stock_after);
        $this->assertSame($sale->getMorphClass(), $movement->reference_type);
        $this->assertSame($sale->id, $movement->reference_id);
        $this->assertSame($owner->id, $movement->created_by);

        $this->assertDatabaseHas('audit_logs', [
            'workspace_id' => $workspace->id,
            'user_id' => $owner->id,
            'action' => 'sale.voided',
            'subject_id' => $sale->id,
        ]);
    }

    public function test_void_requires_a_reason_and_changes_nothing_when_missing(): void
    {
        $owner = User::factory()->create();
        $workspace = $this->createWorkspaceFor($owner);
        $product = Product::factory()->withStock('10.000')->create([
            'workspace_id' => $workspace->id,
            'price' => '1000.00',
        ]);

        $sale = $this->recordSale($owner, $product, '2');

        $this->actingAs($owner)
            ->post(route('sales.void', $sale), ['reason' => ''])
            ->assertSessionHasErrors('reason');

        $this->assertFalse($sale->fresh()->isVoided());
        $this->assertSame('8.000', (string) $product->fresh()->stock_quantity);
        $this->assertSame(1, StockMovement::withoutGlobalScopes()->count());
    }

    public function test_sale_with_an_invoice_cannot_be_voided(): void
    {
        $owner = User::factory()->create();
        $workspace = $this->createWorkspaceFor($owner);
        $client = Client::factory()->create(['workspace_id' => $workspace->id]);
        $product = Product::factory()->withStock('10.000')->create([
            'workspace_id' => $workspace->id,
            'price' => '100000.00',
        ]);

        $sale = $this->recordSale($owner, $product, '3', $client);

        $this->actingAs($owner)
            ->post(route('sales.invoice', $sale))
            ->assertSessionHasNoErrors();

        $this->actingAs($owner)
            ->post(route('sales.void', $sale), ['reason' => 'Salah input'])
            ->assertForbidden();

        $this->assertFalse($sale->fresh()->isVoided());
        $this->assertSame('7.000', (string) $product->fresh()->stock_quantity);
        $this->assertSame(0, StockMovement::withoutGlobalScopes()
            ->where('type', StockMovementType::In->value)
            ->count());
    }

    public function test_sale_with_a_recorded_return_cannot_be_voided(): void
    {
        $owner = User::factory()->create();
        $workspace = $this->createWorkspaceFor($owner);
        $product = Product::factory()->withStock('10.000')->create([
            'workspace_id' => $workspace->id,
            'price' => '100000.00',
        ]);

        $sale = $this->recordSale($owner, $product, '3');
        $saleItem = $sale->items()->firstOrFail();

        $this->actingAs($owner)->post(route('sales.returns.store', $sale), [
            'return_date' => now()->toDateString(),
            'reason' => 'Kemasan rusak',
            'notes' => '',
            'items' => [
                ['sale_item_id' => (string) $saleItem->id, 'quantity' => '1'],
            ],
        ])->assertSessionHasNoErrors();

        $this->assertSame('8.000', (string) $product->fresh()->stock_quantity);

        $this->actingAs($owner)
            ->post(route('sales.void', $sale), ['reason' => 'Salah input'])
            ->assertForbidden();

        $this->assertFalse($sale->fresh()->isVoided());
        $this->assertSame('8.000', (string) $product->fresh()->stock_quantity);
    }

    public function test_member_cannot_void_a_sale(): void
    {
        $member = User::factory()->create();
        $workspace = $this->createWorkspaceFor($member, WorkspaceRole::Member);
        $sale = Sale::factory()->withItems([
            ['description' => 'Jasa desain', 'quantity' => '1', 'unit_price' => '500000.00'],
        ])->create(['workspace_id' => $workspace->id]);

        $this->actingAs($member)
            ->post(route('sales.void', $sale), ['reason' => 'Salah input'])
            ->assertForbidden();

        $this->assertFalse($sale->fresh()->isVoided());
    }

    public function test_voiding_a_service_sale_does_not_create_a_stock_movement(): void
    {
        $owner = User::factory()->create();
        $workspace = $this->createWorkspaceFor($owner);
        $service = Product::factory()->service()->create([
            'workspace_id' => $workspace->id,
            'name' => 'Jasa desain',
            'price' => '500000.00',
        ]);

        $sale = $this->recordSale($owner, $service, '2');

        $this->actingAs($owner)
            ->post(route('sales.void', $sale), ['reason' => 'Salah input'])
            ->assertSessionHasNoErrors();

        $this->assertTrue($sale->fresh()->isVoided());
        $this->assertSame(0, StockMovement::withoutGlobalScopes()->count());
    }

    public function test_voided_sale_cannot_be_invoiced_or_returned_again(): void
    {
        $owner = User::factory()->create();
        $workspace = $this->createWorkspaceFor($owner);
        $product = Product::factory()->withStock('10.000')->create([
            'workspace_id' => $workspace->id,
            'price' => '100000.00',
        ]);

        $sale = $this->recordSale($owner, $product, '2');

        $this->actingAs($owner)
            ->post(route('sales.void', $sale), ['reason' => 'Salah input'])
            ->assertSessionHasNoErrors();

        $this->actingAs($owner)
            ->post(route('sales.void', $sale), ['reason' => 'Salah input lagi'])
            ->assertForbidden();

        $this->actingAs($owner)
            ->post(route('sales.invoice', $sale))
            ->assertForbidden();

        $this->actingAs($owner)
            ->get(route('sales.returns.create', $sale))
            ->assertForbidden();

        $this->assertSame('10.000', (string) $product->fresh()->stock_quantity);
    }

    public function test_voided_sale_is_marked_on_the_detail_and_index_pages(): void
    {
        $owner = User::factory()->create();
        $workspace = $this->createWorkspaceFor($owner);
        $product = Product::factory()->withStock('10.000')->create([
            'workspace_id' => $workspace->id,
            'name' => 'Produk Void',
            'price' => '100000.00',
        ]);

        $sale = $this->recordSale($owner, $product, '2');

        $this->actingAs($owner)
            ->post(route('sales.void', $sale), ['reason' => 'Salah input'])
            ->assertSessionHasNoErrors();

        $this->actingAs($owner)
            ->get(route('sales.show', $sale))
            ->assertOk()
            ->assertSee('Void')
            ->assertSee('Penjualan ini dibatalkan')
            ->assertSee('Salah input')
            ->assertDontSee('Buat invoice draf');

        $this->actingAs($owner)
            ->get(route('sales.index'))
            ->assertOk()
            ->assertSee($sale->sale_number)
            ->assertSee('Void');
    }

    private function recordSale(User $user, Product $product, string $quantity, ?Client $client = null): Sale
    {
        $this->actingAs($user)->post(route('sales.store'), [
            'client_id' => $client !== null ? (string) $client->id : '',
            'sale_date' => now()->toDateString(),
            'tax_rate' => '',
            'notes' => '',
            'items' => [
                ['product_id' => (string) $product->id, 'quantity' => $quantity],
            ],
        ])->assertSessionHasNoErrors();

        return Sale::withoutGlobalScopes()->latest('id')->firstOrFail();
    }
}
