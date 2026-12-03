<?php

namespace Tests\Feature;

use App\Enums\ProductType;
use App\Enums\WorkspaceRole;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_can_create_a_product_with_zero_initial_stock(): void
    {
        $owner = User::factory()->create();
        $workspace = $this->createWorkspaceFor($owner);

        $this->actingAs($owner)
            ->post(route('products.store'), $this->payload([
                'name' => 'Kaos Polos',
                'sku' => 'KAOS-001',
                'price' => '150000.00',
                'cost_price' => '100000.00',
            ]))
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $product = Product::withoutGlobalScopes()->latest('id')->firstOrFail();

        $this->assertSame($workspace->id, $product->workspace_id);
        $this->assertSame($owner->id, $product->created_by);
        $this->assertSame(ProductType::Product, $product->type);
        $this->assertTrue($product->track_stock);
        $this->assertSame('0.000', (string) $product->stock_quantity);
        $this->assertSame('150000.00', (string) $product->price);
        $this->assertSame('100000.00', (string) $product->cost_price);

        $this->assertDatabaseHas('audit_logs', [
            'workspace_id' => $workspace->id,
            'user_id' => $owner->id,
            'action' => 'product.created',
            'subject_type' => $product->getMorphClass(),
            'subject_id' => $product->id,
        ]);
    }

    public function test_service_is_created_without_stock_tracking(): void
    {
        $owner = User::factory()->create();
        $this->createWorkspaceFor($owner);

        $this->actingAs($owner)
            ->post(route('products.store'), $this->payload([
                'name' => 'Jasa Desain',
                'type' => ProductType::Service->value,
                'unit' => 'proyek',
                'price' => '750000.00',
                'track_stock' => '1',
            ]))
            ->assertSessionHasNoErrors();

        $product = Product::withoutGlobalScopes()->latest('id')->firstOrFail();

        $this->assertSame(ProductType::Service, $product->type);
        $this->assertFalse($product->track_stock);
        $this->assertSame('0.000', (string) $product->stock_quantity);
    }

    public function test_multiple_products_can_omit_sku(): void
    {
        $owner = User::factory()->create();
        $this->createWorkspaceFor($owner);

        $this->actingAs($owner)
            ->post(route('products.store'), $this->payload(['name' => 'Tanpa SKU 1', 'sku' => '']))
            ->assertSessionHasNoErrors();

        $this->actingAs($owner)
            ->post(route('products.store'), $this->payload(['name' => 'Tanpa SKU 2', 'sku' => '']))
            ->assertSessionHasNoErrors();

        $this->assertSame(2, Product::withoutGlobalScopes()->whereNull('sku')->count());
    }

    public function test_sku_must_be_unique_inside_the_workspace(): void
    {
        $owner = User::factory()->create();
        $workspace = $this->createWorkspaceFor($owner);

        Product::factory()->create([
            'workspace_id' => $workspace->id,
            'sku' => 'KAOS-001',
        ]);

        $this->actingAs($owner)
            ->post(route('products.store'), $this->payload(['sku' => 'KAOS-001']))
            ->assertSessionHasErrors('sku');

        $this->assertSame(1, Product::withoutGlobalScopes()->where('workspace_id', $workspace->id)->count());
    }

    public function test_negative_price_is_rejected(): void
    {
        $owner = User::factory()->create();
        $this->createWorkspaceFor($owner);

        $this->actingAs($owner)
            ->post(route('products.store'), $this->payload(['price' => '-1.00']))
            ->assertSessionHasErrors('price');

        $this->assertSame(0, Product::withoutGlobalScopes()->count());
    }

    public function test_owner_can_update_a_product(): void
    {
        $owner = User::factory()->create();
        $workspace = $this->createWorkspaceFor($owner);
        $product = Product::factory()->create([
            'workspace_id' => $workspace->id,
            'name' => 'Nama Lama',
            'price' => '100000.00',
        ]);

        $this->actingAs($owner)
            ->patch(route('products.update', $product), $this->payload([
                'name' => 'Nama Baru',
                'price' => '175000.00',
            ]))
            ->assertRedirect(route('products.show', $product))
            ->assertSessionHasNoErrors();

        $product->refresh();

        $this->assertSame('Nama Baru', $product->name);
        $this->assertSame('175000.00', (string) $product->price);
    }

    public function test_product_with_stock_cannot_be_changed_into_a_service(): void
    {
        $owner = User::factory()->create();
        $workspace = $this->createWorkspaceFor($owner);
        $product = Product::factory()->withStock('2.000')->create([
            'workspace_id' => $workspace->id,
        ]);

        $this->actingAs($owner)
            ->patch(route('products.update', $product), $this->payload([
                'name' => $product->name,
                'type' => ProductType::Service->value,
                'unit' => 'jasa',
            ]))
            ->assertSessionHasErrors('type');

        $this->assertSame(ProductType::Product, $product->fresh()->type);
        $this->assertSame('2.000', (string) $product->fresh()->stock_quantity);
    }

    public function test_owner_can_delete_a_product_only_when_stock_is_empty(): void
    {
        $owner = User::factory()->create();
        $workspace = $this->createWorkspaceFor($owner);

        $empty = Product::factory()->create(['workspace_id' => $workspace->id]);
        $filled = Product::factory()->withStock('3.000')->create(['workspace_id' => $workspace->id]);

        $this->actingAs($owner)
            ->delete(route('products.destroy', $filled))
            ->assertSessionHasErrors('product');

        $this->assertNull($filled->fresh()->deleted_at);

        $this->actingAs($owner)
            ->delete(route('products.destroy', $empty))
            ->assertRedirect(route('products.index'))
            ->assertSessionHasNoErrors();

        $this->assertSoftDeleted('products', ['id' => $empty->id]);
    }

    public function test_members_can_create_and_update_but_not_delete_products(): void
    {
        $owner = User::factory()->create();
        $workspace = $this->createWorkspaceFor($owner);

        $member = User::factory()->create(['current_workspace_id' => $workspace->id]);
        $this->attachToWorkspace($member, $workspace, WorkspaceRole::Member);

        $this->actingAs($member)
            ->post(route('products.store'), $this->payload(['name' => 'Produk Anggota']))
            ->assertSessionHasNoErrors();

        $product = Product::withoutGlobalScopes()->latest('id')->firstOrFail();

        $this->actingAs($member)
            ->patch(route('products.update', $product), $this->payload(['name' => 'Produk Diubah']))
            ->assertSessionHasNoErrors();

        $this->actingAs($member)
            ->delete(route('products.destroy', $product))
            ->assertForbidden();

        $this->assertNull($product->fresh()->deleted_at);
    }

    public function test_owner_can_render_product_pages_and_filter_by_type(): void
    {
        $owner = User::factory()->create();
        $workspace = $this->createWorkspaceFor($owner);

        $product = Product::factory()->withStock('4.000')->create([
            'workspace_id' => $workspace->id,
            'name' => 'Produk Tampil',
        ]);

        $service = Product::factory()->service()->create([
            'workspace_id' => $workspace->id,
            'name' => 'Jasa Tampil',
        ]);

        $this->actingAs($owner)
            ->get(route('products.index'))
            ->assertOk()
            ->assertSee('Produk Tampil')
            ->assertSee('Jasa Tampil');

        $this->actingAs($owner)
            ->get(route('products.index', ['type' => ProductType::Service->value]))
            ->assertOk()
            ->assertSee('Jasa Tampil')
            ->assertDontSee('Produk Tampil');

        $this->actingAs($owner)->get(route('products.create'))->assertOk();
        $this->actingAs($owner)->get(route('products.edit', $product))->assertOk()->assertSee('Produk Tampil');

        $this->actingAs($owner)
            ->get(route('products.show', $service))
            ->assertOk()
            ->assertSee('Jasa Tampil')
            ->assertSee('Jasa tidak memakai stok');
    }

    /**
     * @param  array<string, string>  $overrides
     * @return array<string, string>
     */
    private function payload(array $overrides = []): array
    {
        return [
            'name' => 'Produk Contoh',
            'sku' => '',
            'description' => '',
            'type' => ProductType::Product->value,
            'unit' => 'pcs',
            'price' => '100000.00',
            'cost_price' => '',
            'track_stock' => '1',
            'is_active' => '1',
            ...$overrides,
        ];
    }
}
