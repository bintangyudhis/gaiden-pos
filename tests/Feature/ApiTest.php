<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\Supplier;
use App\Models\User;
use App\Models\Warehouse;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ApiTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
        $this->owner = User::factory()->create();
        $this->owner->assignRole('owner');
    }

    public function test_api_produk_tanpa_token_mengembalikan_401(): void
    {
        $this->getJson('/api/v1/products')->assertUnauthorized();
    }

    public function test_api_produk_dengan_token_mengembalikan_daftar(): void
    {
        Product::factory()->count(3)->create();
        $token = $this->owner->createToken('tes')->plainTextToken;

        $response = $this->withHeader('Authorization', 'Bearer '.$token)
            ->getJson('/api/v1/products');

        $response->assertOk();
        $response->assertJsonStructure(['data', 'current_page', 'per_page', 'total']);
        $this->assertCount(3, $response->json('data'));
    }

    public function test_api_produk_membatasi_per_page_maksimal_100(): void
    {
        Product::factory()->count(3)->create();
        $token = $this->owner->createToken('tes')->plainTextToken;

        $response = $this->withHeader('Authorization', 'Bearer '.$token)
            ->getJson('/api/v1/products?per_page=500');

        $response->assertOk();
        $this->assertSame(100, $response->json('per_page'));
    }

    public function test_api_kategori_dengan_token_mengembalikan_daftar(): void
    {
        Category::factory()->count(2)->create();
        $token = $this->owner->createToken('tes')->plainTextToken;

        $response = $this->withHeader('Authorization', 'Bearer '.$token)
            ->getJson('/api/v1/categories');

        $response->assertOk();
        $this->assertCount(2, $response->json());
    }

    public function test_api_pembelian_tanpa_token_mengembalikan_401(): void
    {
        $this->getJson('/api/v1/purchases')->assertUnauthorized();
    }

    public function test_api_pembelian_buat_po_draf_dan_lihat_detail(): void
    {
        $supplier = Supplier::factory()->create();
        $warehouse = Warehouse::factory()->create();
        $product = Product::factory()->create(['purchase_price' => 8000]);
        $token = $this->owner->createToken('tes')->plainTextToken;

        $response = $this->withHeader('Authorization', 'Bearer '.$token)
            ->postJson('/api/v1/purchases', [
                'supplier_id' => $supplier->id,
                'warehouse_id' => $warehouse->id,
                'purchase_date' => '2026-12-03',
                'tax_percent' => 11,
                'items' => [['product_id' => $product->id, 'qty' => 10, 'purchase_price' => 8000]],
            ]);

        $response->assertCreated();
        $response->assertJsonPath('status', 'draft');
        // Total: 80000 + PPN 11% = 88800.
        $response->assertJsonPath('total', '88800.00');
        $purchaseId = $response->json('id');

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->getJson('/api/v1/purchases/'.$purchaseId)
            ->assertOk()
            ->assertJsonPath('number', $response->json('number'));

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->getJson('/api/v1/purchases')
            ->assertOk()
            ->assertJsonPath('total', 1);
    }
}
