<?php

namespace Tests\Feature;

use App\Enums\StockMovementType;
use App\Enums\WorkspaceRole;
use App\Models\AuditLog;
use App\Models\Product;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StockMovementTest extends TestCase
{
    use RefreshDatabase;

    public function test_stock_in_increases_quantity_and_writes_a_ledger_row(): void
    {
        $owner = User::factory()->create();
        $workspace = $this->createWorkspaceFor($owner);
        $product = Product::factory()->create([
            'workspace_id' => $workspace->id,
            'stock_quantity' => '0.000',
        ]);

        $this->actingAs($owner)
            ->post(route('products.stock.store', $product), $this->movement([
                'type' => StockMovementType::In->value,
                'quantity' => '5',
                'note' => 'Pembelian awal',
            ]))
            ->assertRedirect(route('products.show', $product))
            ->assertSessionHasNoErrors();

        $product->refresh();

        $this->assertSame('5.000', (string) $product->stock_quantity);

        $movement = StockMovement::withoutGlobalScopes()->latest('id')->firstOrFail();

        $this->assertSame($workspace->id, $movement->workspace_id);
        $this->assertSame($product->id, $movement->product_id);
        $this->assertSame(StockMovementType::In, $movement->type);
        $this->assertSame('5.000', (string) $movement->quantity);
        $this->assertSame('0.000', (string) $movement->stock_before);
        $this->assertSame('5.000', (string) $movement->stock_after);
        $this->assertSame('Pembelian awal', $movement->note);
        $this->assertSame($owner->id, $movement->created_by);
    }

    public function test_stock_out_reduces_quantity_and_stores_a_negative_delta(): void
    {
        $owner = User::factory()->create();
        $workspace = $this->createWorkspaceFor($owner);
        $product = Product::factory()->withStock('10.000')->create([
            'workspace_id' => $workspace->id,
        ]);

        $this->actingAs($owner)
            ->post(route('products.stock.store', $product), $this->movement([
                'type' => StockMovementType::Out->value,
                'quantity' => '3',
            ]))
            ->assertSessionHasNoErrors();

        $product->refresh();

        $this->assertSame('7.000', (string) $product->stock_quantity);

        $movement = StockMovement::withoutGlobalScopes()->latest('id')->firstOrFail();

        $this->assertSame(StockMovementType::Out, $movement->type);
        $this->assertSame('-3.000', (string) $movement->quantity);
        $this->assertSame('10.000', (string) $movement->stock_before);
        $this->assertSame('7.000', (string) $movement->stock_after);
    }

    public function test_adjustment_applies_its_own_sign(): void
    {
        $owner = User::factory()->create();
        $workspace = $this->createWorkspaceFor($owner);
        $product = Product::factory()->withStock('5.000')->create([
            'workspace_id' => $workspace->id,
        ]);

        $this->actingAs($owner)
            ->post(route('products.stock.store', $product), $this->movement([
                'type' => StockMovementType::Adjustment->value,
                'quantity' => '-2',
                'note' => 'Barang rusak',
            ]))
            ->assertSessionHasNoErrors();

        $this->assertSame('3.000', (string) $product->fresh()->stock_quantity);

        $this->actingAs($owner)
            ->post(route('products.stock.store', $product), $this->movement([
                'type' => StockMovementType::Adjustment->value,
                'quantity' => '4',
                'note' => 'Stok opname',
            ]))
            ->assertSessionHasNoErrors();

        $this->assertSame('7.000', (string) $product->fresh()->stock_quantity);
        $this->assertSame(2, StockMovement::withoutGlobalScopes()->count());
    }

    public function test_stock_out_that_exceeds_available_stock_is_rejected(): void
    {
        $owner = User::factory()->create();
        $workspace = $this->createWorkspaceFor($owner);
        $product = Product::factory()->withStock('2.000')->create([
            'workspace_id' => $workspace->id,
        ]);

        $this->actingAs($owner)
            ->post(route('products.stock.store', $product), $this->movement([
                'type' => StockMovementType::Out->value,
                'quantity' => '5',
            ]))
            ->assertSessionHasErrors('quantity');

        $this->assertSame('2.000', (string) $product->fresh()->stock_quantity);
        $this->assertSame(0, StockMovement::withoutGlobalScopes()->count());
    }

    public function test_zero_quantity_is_rejected(): void
    {
        $owner = User::factory()->create();
        $workspace = $this->createWorkspaceFor($owner);
        $product = Product::factory()->create(['workspace_id' => $workspace->id]);

        $this->actingAs($owner)
            ->post(route('products.stock.store', $product), $this->movement([
                'type' => StockMovementType::In->value,
                'quantity' => '0',
            ]))
            ->assertSessionHasErrors('quantity');

        $this->assertSame('0.000', (string) $product->fresh()->stock_quantity);
        $this->assertSame(0, StockMovement::withoutGlobalScopes()->count());
    }

    public function test_quantity_with_more_than_three_decimals_is_rejected(): void
    {
        $owner = User::factory()->create();
        $workspace = $this->createWorkspaceFor($owner);
        $product = Product::factory()->create(['workspace_id' => $workspace->id]);

        $this->actingAs($owner)
            ->post(route('products.stock.store', $product), $this->movement([
                'type' => StockMovementType::In->value,
                'quantity' => '1.2345',
            ]))
            ->assertSessionHasErrors('quantity');

        $this->assertSame('0.000', (string) $product->fresh()->stock_quantity);
    }

    public function test_service_cannot_record_stock(): void
    {
        $owner = User::factory()->create();
        $workspace = $this->createWorkspaceFor($owner);
        $service = Product::factory()->service()->create([
            'workspace_id' => $workspace->id,
        ]);

        $this->actingAs($owner)
            ->post(route('products.stock.store', $service), $this->movement([
                'type' => StockMovementType::In->value,
                'quantity' => '5',
            ]))
            ->assertSessionHasErrors('quantity');

        $this->assertSame('0.000', (string) $service->fresh()->stock_quantity);
        $this->assertSame(0, StockMovement::withoutGlobalScopes()->count());
    }

    public function test_member_can_record_stock(): void
    {
        $owner = User::factory()->create();
        $workspace = $this->createWorkspaceFor($owner);
        $product = Product::factory()->create(['workspace_id' => $workspace->id]);

        $member = User::factory()->create(['current_workspace_id' => $workspace->id]);
        $this->attachToWorkspace($member, $workspace, WorkspaceRole::Member);

        $this->actingAs($member)
            ->post(route('products.stock.store', $product), $this->movement([
                'type' => StockMovementType::In->value,
                'quantity' => '2',
            ]))
            ->assertSessionHasNoErrors();

        $this->assertSame('2.000', (string) $product->fresh()->stock_quantity);
        $this->assertSame($member->id, StockMovement::withoutGlobalScopes()->latest('id')->firstOrFail()->created_by);
    }

    public function test_unknown_movement_type_is_rejected(): void
    {
        $owner = User::factory()->create();
        $workspace = $this->createWorkspaceFor($owner);
        $product = Product::factory()->create(['workspace_id' => $workspace->id]);

        $this->actingAs($owner)
            ->post(route('products.stock.store', $product), $this->movement([
                'type' => 'transfer',
                'quantity' => '1',
            ]))
            ->assertSessionHasErrors('type');

        $this->assertSame(0, StockMovement::withoutGlobalScopes()->count());
    }

    public function test_stock_movement_is_audited(): void
    {
        $owner = User::factory()->create();
        $workspace = $this->createWorkspaceFor($owner);
        $product = Product::factory()->create(['workspace_id' => $workspace->id]);

        $this->actingAs($owner)
            ->post(route('products.stock.store', $product), $this->movement([
                'type' => StockMovementType::In->value,
                'quantity' => '8',
            ]))
            ->assertSessionHasNoErrors();

        $audit = AuditLog::query()
            ->where('action', 'product.stock_recorded')
            ->latest('id')
            ->firstOrFail();

        $this->assertSame($workspace->id, $audit->workspace_id);
        $this->assertSame($owner->id, $audit->user_id);
        $this->assertSame($product->id, $audit->subject_id);
        $this->assertSame('in', $audit->properties['type']);
        $this->assertSame('8.000', $audit->properties['quantity']);
        $this->assertSame('8.000', $audit->properties['stock_after']);
    }

    public function test_blank_note_is_stored_as_null(): void
    {
        $owner = User::factory()->create();
        $workspace = $this->createWorkspaceFor($owner);
        $product = Product::factory()->create(['workspace_id' => $workspace->id]);

        $this->actingAs($owner)
            ->post(route('products.stock.store', $product), $this->movement([
                'type' => StockMovementType::In->value,
                'quantity' => '1',
                'note' => '   ',
            ]))
            ->assertSessionHasNoErrors();

        $this->assertNull(StockMovement::withoutGlobalScopes()->latest('id')->firstOrFail()->note);
    }

    public function test_product_detail_page_shows_the_stock_ledger(): void
    {
        $owner = User::factory()->create();
        $workspace = $this->createWorkspaceFor($owner);
        $product = Product::factory()->withStock('6.000')->create([
            'workspace_id' => $workspace->id,
            'name' => 'Kopi Arabika',
        ]);

        StockMovement::factory()->forProduct($product)->create([
            'type' => StockMovementType::In,
            'quantity' => '6.000',
            'stock_before' => '0.000',
            'stock_after' => '6.000',
            'note' => 'Stok awal',
            'created_by' => $owner->id,
        ]);

        $this->actingAs($owner)
            ->get(route('products.show', $product))
            ->assertOk()
            ->assertSee('Kopi Arabika')
            ->assertSee('Stok awal')
            ->assertSee('6');
    }

    /**
     * @param  array<string, string>  $overrides
     * @return array<string, string>
     */
    private function movement(array $overrides = []): array
    {
        return [
            'type' => StockMovementType::In->value,
            'quantity' => '1',
            'note' => '',
            ...$overrides,
        ];
    }
}
