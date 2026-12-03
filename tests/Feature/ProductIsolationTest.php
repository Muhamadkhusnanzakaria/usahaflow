<?php

namespace Tests\Feature;

use App\Enums\ProductType;
use App\Models\Product;
use App\Models\User;
use App\Support\WorkspaceContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductIsolationTest extends TestCase
{
    use RefreshDatabase;

    public function test_cross_workspace_detail_returns_not_found(): void
    {
        [$user, , $foreignProduct] = $this->twoWorkspaceScenario();

        $this->actingAs($user)
            ->get(route('products.show', $foreignProduct))
            ->assertNotFound();
    }

    public function test_cross_workspace_edit_returns_not_found(): void
    {
        [$user, , $foreignProduct] = $this->twoWorkspaceScenario();

        $this->actingAs($user)
            ->get(route('products.edit', $foreignProduct))
            ->assertNotFound();
    }

    public function test_cross_workspace_update_returns_not_found_and_leaves_record_unchanged(): void
    {
        [$user, , $foreignProduct] = $this->twoWorkspaceScenario();

        $this->actingAs($user)
            ->patch(route('products.update', $foreignProduct), [
                'name' => 'Nama Diambil Alih',
                'type' => ProductType::Product->value,
                'unit' => 'pcs',
                'price' => '99000.00',
            ])
            ->assertNotFound();

        $this->assertDatabaseHas('products', [
            'id' => $foreignProduct->id,
            'name' => $foreignProduct->name,
            'price' => $foreignProduct->price,
        ]);
    }

    public function test_cross_workspace_delete_returns_not_found_and_leaves_record_unchanged(): void
    {
        [$user, , $foreignProduct] = $this->twoWorkspaceScenario();

        $this->actingAs($user)
            ->delete(route('products.destroy', $foreignProduct))
            ->assertNotFound();

        $this->assertDatabaseHas('products', ['id' => $foreignProduct->id, 'deleted_at' => null]);
    }

    public function test_cross_workspace_stock_record_returns_not_found(): void
    {
        [$user, , $foreignProduct] = $this->twoWorkspaceScenario();

        $this->actingAs($user)
            ->post(route('products.stock.store', $foreignProduct), [
                'type' => 'in',
                'quantity' => '5',
            ])
            ->assertNotFound();

        $this->assertSame('0.000', (string) $foreignProduct->fresh()->stock_quantity);
        $this->assertDatabaseCount('stock_movements', 0);
    }

    public function test_cross_workspace_product_is_absent_from_list(): void
    {
        [$user, $ownProduct, $foreignProduct] = $this->twoWorkspaceScenario();

        $this->actingAs($user)
            ->get(route('products.index'))
            ->assertOk()
            ->assertSee($ownProduct->name)
            ->assertDontSee($foreignProduct->name);
    }

    public function test_global_scope_fails_closed_without_workspace_context(): void
    {
        [, $ownProduct, $foreignProduct] = $this->twoWorkspaceScenario();

        $context = app(WorkspaceContext::class);
        $context->forget();

        $this->assertSame(0, Product::query()->count());
        $this->assertSame(2, Product::withoutGlobalScopes()->count());

        $context->set($ownProduct->workspace()->withoutGlobalScopes()->first(), null);

        $this->assertSame(1, Product::query()->count());
        $this->assertTrue(Product::query()->whereKey($ownProduct->id)->exists());
        $this->assertFalse(Product::query()->whereKey($foreignProduct->id)->exists());
    }

    /**
     * @return array{0: User, 1: Product, 2: Product}
     */
    private function twoWorkspaceScenario(): array
    {
        $user = User::factory()->create();
        $workspace = $this->createWorkspaceFor($user);

        $otherUser = User::factory()->create();
        $foreignWorkspace = $this->createWorkspaceFor($otherUser);

        $ownProduct = Product::factory()->create([
            'workspace_id' => $workspace->id,
            'name' => 'Produk Sendiri',
        ]);

        $foreignProduct = Product::factory()->create([
            'workspace_id' => $foreignWorkspace->id,
            'name' => 'Produk Asing',
        ]);

        return [$user, $ownProduct, $foreignProduct];
    }
}
