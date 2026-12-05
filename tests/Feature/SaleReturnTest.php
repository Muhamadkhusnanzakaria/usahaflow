<?php

namespace Tests\Feature;

use App\Enums\StockMovementType;
use App\Enums\WorkspaceRole;
use App\Models\Product;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\SaleReturn;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SaleReturnTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_can_record_a_partial_return_and_restore_stock(): void
    {
        $owner = User::factory()->create();
        $workspace = $this->createWorkspaceFor($owner);
        $product = Product::factory()->withStock('5.000')->create([
            'workspace_id' => $workspace->id,
            'name' => 'Kopi Arabika',
            'unit' => 'pcs',
            'price' => '100000.00',
            'cost_price' => '60000.00',
        ]);

        $sale = $this->recordSale($owner, $product, '3');
        $saleItem = $sale->items->firstOrFail();

        $response = $this->actingAs($owner)->post(
            route('sales.returns.store', $sale),
            $this->returnPayload($saleItem, '1', ['reason' => 'Kemasan rusak']),
        );

        $saleReturn = SaleReturn::withoutGlobalScopes()->latest('id')->firstOrFail();

        $response
            ->assertRedirect(route('sales.returns.show', [$sale, $saleReturn]))
            ->assertSessionHasNoErrors();

        $this->assertSame($workspace->id, $saleReturn->workspace_id);
        $this->assertSame($sale->id, $saleReturn->sale_id);
        $this->assertSame($owner->id, $saleReturn->created_by);
        $this->assertMatchesRegularExpression('/^RET\/\d{6}\/0001$/', $saleReturn->return_number);
        $this->assertSame('100000.00', (string) $saleReturn->subtotal);
        $this->assertSame('100000.00', (string) $saleReturn->total);
        $this->assertSame('Kemasan rusak', $saleReturn->reason);

        $returnItem = $saleReturn->items()->firstOrFail();

        $this->assertSame($saleItem->id, $returnItem->sale_item_id);
        $this->assertSame($product->id, $returnItem->product_id);
        $this->assertSame('Kopi Arabika', $returnItem->description);
        $this->assertSame('1.000', (string) $returnItem->quantity);
        $this->assertSame('100000.00', (string) $returnItem->unit_price);
        $this->assertSame('60000.00', (string) $returnItem->cost_price);
        $this->assertSame('100000.00', (string) $returnItem->line_total);

        $this->assertSame('3.000', (string) $product->fresh()->stock_quantity);

        $movement = StockMovement::withoutGlobalScopes()->latest('id')->firstOrFail();

        $this->assertSame(StockMovementType::In, $movement->type);
        $this->assertSame('1.000', (string) $movement->quantity);
        $this->assertSame('2.000', (string) $movement->stock_before);
        $this->assertSame('3.000', (string) $movement->stock_after);
        $this->assertSame($saleReturn->getMorphClass(), $movement->reference_type);
        $this->assertSame($saleReturn->id, $movement->reference_id);

        $this->assertDatabaseHas('audit_logs', [
            'workspace_id' => $workspace->id,
            'user_id' => $owner->id,
            'action' => 'sale_return.created',
            'subject_type' => $saleReturn->getMorphClass(),
            'subject_id' => $saleReturn->id,
        ]);
    }

    public function test_return_quantity_cannot_exceed_the_remaining_amount(): void
    {
        $owner = User::factory()->create();
        $workspace = $this->createWorkspaceFor($owner);
        $product = Product::factory()->withStock('5.000')->create([
            'workspace_id' => $workspace->id,
            'price' => '100000.00',
        ]);

        $sale = $this->recordSale($owner, $product, '2');
        $saleItem = $sale->items->firstOrFail();

        $this->actingAs($owner)
            ->post(route('sales.returns.store', $sale), $this->returnPayload($saleItem, '1.5'))
            ->assertSessionHasNoErrors();

        $this->actingAs($owner)
            ->post(route('sales.returns.store', $sale), $this->returnPayload($saleItem, '0.6'))
            ->assertSessionHasErrors('items');

        $this->assertSame(1, SaleReturn::withoutGlobalScopes()->count());

        $this->actingAs($owner)
            ->post(route('sales.returns.store', $sale), $this->returnPayload($saleItem, '0.5'))
            ->assertSessionHasNoErrors();

        $this->assertSame(2, SaleReturn::withoutGlobalScopes()->count());
        $this->assertSame('5.000', (string) $product->fresh()->stock_quantity);
    }

    public function test_return_item_must_belong_to_the_sale(): void
    {
        $owner = User::factory()->create();
        $workspace = $this->createWorkspaceFor($owner);
        $product = Product::factory()->withStock('5.000')->create([
            'workspace_id' => $workspace->id,
            'price' => '100000.00',
        ]);

        $sale = $this->recordSale($owner, $product, '2');
        $otherSale = $this->recordSale($owner, $product, '1');
        $otherItem = $otherSale->items->firstOrFail();

        $this->actingAs($owner)
            ->post(route('sales.returns.store', $sale), $this->returnPayload($otherItem, '1'))
            ->assertSessionHasErrors('items.0.sale_item_id');

        $this->assertSame(0, SaleReturn::withoutGlobalScopes()->count());
    }

    public function test_service_return_records_value_without_stock_movement(): void
    {
        $owner = User::factory()->create();
        $workspace = $this->createWorkspaceFor($owner);
        $service = Product::factory()->service()->create([
            'workspace_id' => $workspace->id,
            'price' => '250000.00',
        ]);

        $sale = $this->recordSale($owner, $service, '1');
        $saleItem = $sale->items->firstOrFail();

        $this->actingAs($owner)
            ->post(route('sales.returns.store', $sale), $this->returnPayload($saleItem, '1'))
            ->assertSessionHasNoErrors();

        $saleReturn = SaleReturn::withoutGlobalScopes()->latest('id')->firstOrFail();

        $this->assertSame('250000.00', (string) $saleReturn->total);
        $this->assertSame(0, StockMovement::withoutGlobalScopes()->count());
    }

    public function test_member_can_record_a_return(): void
    {
        $member = User::factory()->create();
        $workspace = $this->createWorkspaceFor($member, WorkspaceRole::Member);
        $product = Product::factory()->withStock('3.000')->create([
            'workspace_id' => $workspace->id,
            'price' => '100000.00',
        ]);

        $sale = $this->recordSale($member, $product, '2');
        $saleItem = $sale->items->firstOrFail();

        $this->actingAs($member)
            ->post(route('sales.returns.store', $sale), $this->returnPayload($saleItem, '1'))
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->assertSame(1, SaleReturn::withoutGlobalScopes()->count());
    }

    public function test_return_pages_render_and_list_the_document(): void
    {
        $owner = User::factory()->create();
        $workspace = $this->createWorkspaceFor($owner);
        $product = Product::factory()->withStock('3.000')->create([
            'workspace_id' => $workspace->id,
            'name' => 'Teh Melati',
            'price' => '50000.00',
        ]);

        $sale = $this->recordSale($owner, $product, '2');
        $saleItem = $sale->items->firstOrFail();

        $this->actingAs($owner)
            ->get(route('sales.returns.create', $sale))
            ->assertOk()
            ->assertSee('Catat retur')
            ->assertSee('Teh Melati');

        $this->actingAs($owner)
            ->post(route('sales.returns.store', $sale), $this->returnPayload($saleItem, '1'))
            ->assertSessionHasNoErrors();

        $saleReturn = SaleReturn::withoutGlobalScopes()->latest('id')->firstOrFail();

        $this->actingAs($owner)
            ->get(route('sales.returns.show', [$sale, $saleReturn]))
            ->assertOk()
            ->assertSee($saleReturn->return_number)
            ->assertSee('Jejak audit');

        $this->actingAs($owner)
            ->get(route('sales.show', $sale))
            ->assertOk()
            ->assertSee($saleReturn->return_number);
    }

    public function test_cross_workspace_returns_are_not_found(): void
    {
        $owner = User::factory()->create();
        $workspace = $this->createWorkspaceFor($owner);
        $product = Product::factory()->withStock('3.000')->create([
            'workspace_id' => $workspace->id,
            'price' => '100000.00',
        ]);

        $sale = $this->recordSale($owner, $product, '2');
        $saleItem = $sale->items->firstOrFail();

        $this->actingAs($owner)
            ->post(route('sales.returns.store', $sale), $this->returnPayload($saleItem, '1'))
            ->assertSessionHasNoErrors();

        $saleReturn = SaleReturn::withoutGlobalScopes()->latest('id')->firstOrFail();

        $otherUser = User::factory()->create();
        $this->createWorkspaceFor($otherUser);

        $this->actingAs($otherUser)
            ->get(route('sales.returns.create', $sale))
            ->assertNotFound();

        $this->actingAs($otherUser)
            ->get(route('sales.returns.show', [$sale, $saleReturn]))
            ->assertNotFound();

        $this->actingAs($otherUser)
            ->post(route('sales.returns.store', $sale), $this->returnPayload($saleItem, '1'))
            ->assertNotFound();
    }

    private function recordSale(User $user, Product $product, string $quantity): Sale
    {
        $this->actingAs($user)
            ->post(route('sales.store'), [
                'sale_date' => now()->toDateString(),
                'tax_rate' => null,
                'notes' => null,
                'items' => [
                    ['product_id' => (string) $product->id, 'quantity' => $quantity],
                ],
            ])
            ->assertSessionHasNoErrors();

        return Sale::withoutGlobalScopes()->latest('id')->firstOrFail()->load('items');
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function returnPayload(SaleItem $item, string $quantity, array $overrides = []): array
    {
        return [
            'return_date' => now()->toDateString(),
            'reason' => 'Barang dikembalikan',
            'notes' => '',
            'items' => [
                ['sale_item_id' => (string) $item->id, 'quantity' => $quantity],
            ],
            ...$overrides,
        ];
    }
}
