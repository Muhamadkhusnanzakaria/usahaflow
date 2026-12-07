<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\Sale;
use App\Models\User;
use App\Models\Workspace;
use App\Support\WorkspaceContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SaleIsolationTest extends TestCase
{
    use RefreshDatabase;

    public function test_cross_workspace_detail_returns_not_found(): void
    {
        [$user, , $foreignSale] = $this->twoWorkspaceScenario();

        $this->actingAs($user)
            ->get(route('sales.show', $foreignSale))
            ->assertNotFound();
    }

    public function test_cross_workspace_invoice_generation_returns_not_found(): void
    {
        [$user, , $foreignSale] = $this->twoWorkspaceScenario();

        $this->actingAs($user)
            ->post(route('sales.invoice', $foreignSale))
            ->assertNotFound();
    }

    public function test_cross_workspace_void_returns_not_found(): void
    {
        [$user, , $foreignSale] = $this->twoWorkspaceScenario();

        $this->actingAs($user)
            ->post(route('sales.void', $foreignSale), ['reason' => 'Salah input'])
            ->assertNotFound();
    }

    public function test_cross_workspace_sale_is_absent_from_the_list(): void
    {
        [$user, $ownSale, $foreignSale] = $this->twoWorkspaceScenario();

        $this->actingAs($user)
            ->get(route('sales.index'))
            ->assertOk()
            ->assertSee($ownSale->sale_number)
            ->assertDontSee($foreignSale->sale_number);
    }

    public function test_foreign_products_and_clients_cannot_be_sold(): void
    {
        [$user, , , $foreignWorkspace] = $this->twoWorkspaceScenario();

        $foreignProduct = Product::factory()->withStock('5.000')->create([
            'workspace_id' => $foreignWorkspace->id,
        ]);

        $this->actingAs($user)->post(route('sales.store'), [
            'client_id' => '',
            'sale_date' => now()->toDateString(),
            'tax_rate' => '',
            'notes' => '',
            'items' => [
                ['product_id' => (string) $foreignProduct->id, 'quantity' => '1'],
            ],
        ])->assertSessionHasErrors('items.0.product_id');

        $this->assertSame(2, Sale::withoutGlobalScopes()->count());
        $this->assertSame('5.000', (string) $foreignProduct->fresh()->stock_quantity);
    }

    public function test_global_scope_fails_closed_without_workspace_context(): void
    {
        [, $ownSale, $foreignSale] = $this->twoWorkspaceScenario();

        $context = app(WorkspaceContext::class);
        $context->forget();

        $this->assertSame(0, Sale::query()->count());
        $this->assertSame(2, Sale::withoutGlobalScopes()->count());

        $context->set($ownSale->workspace()->withoutGlobalScopes()->first(), null);

        $this->assertSame(1, Sale::query()->count());
        $this->assertTrue(Sale::query()->whereKey($ownSale->id)->exists());
        $this->assertFalse(Sale::query()->whereKey($foreignSale->id)->exists());
    }

    /**
     * @return array{0: User, 1: Sale, 2: Sale, 3: Workspace}
     */
    private function twoWorkspaceScenario(): array
    {
        $user = User::factory()->create();
        $workspace = $this->createWorkspaceFor($user);

        $ownSale = Sale::factory()->withItems([
            ['description' => 'Item sendiri', 'quantity' => '1', 'unit_price' => '1000.00'],
        ])->create(['workspace_id' => $workspace->id]);

        $otherUser = User::factory()->create();
        $foreignWorkspace = $this->createWorkspaceFor($otherUser);

        $foreignSale = Sale::factory()->withItems([
            ['description' => 'Item asing', 'quantity' => '1', 'unit_price' => '2000.00'],
        ])->create(['workspace_id' => $foreignWorkspace->id]);

        return [$user, $ownSale, $foreignSale, $foreignWorkspace];
    }
}
