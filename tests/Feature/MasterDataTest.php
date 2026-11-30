<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\Unit;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MasterDataTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private User $kasir;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
        $this->owner = User::factory()->create();
        $this->owner->assignRole('owner');
        $this->kasir = User::factory()->create();
        $this->kasir->assignRole('kasir');
    }

    public function test_tamu_diarahkan_ke_login_saat_buka_dashboard(): void
    {
        $this->get('/dashboard')->assertRedirect('/login');
    }

    public function test_user_tanpa_peran_tidak_bisa_buka_dashboard(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get('/dashboard')->assertForbidden();
    }

    public function test_owner_bisa_buka_dashboard_dengan_statistik(): void
    {
        $response = $this->actingAs($this->owner)->get('/dashboard');

        $response->assertOk();
        $response->assertInertia(fn ($page) => $page
            ->component('Dashboard')
            ->has('stats')
            ->has('low_stock_products'));
    }

    public function test_owner_bisa_tambah_kategori(): void
    {
        $response = $this->actingAs($this->owner)->post('/kategori', [
            'name' => 'Minuman',
            'description' => 'Aneka minuman',
            'is_active' => true,
        ]);

        $response->assertRedirect('/kategori');
        $this->assertDatabaseHas('categories', ['name' => 'Minuman']);
    }

    public function test_tambah_kategori_gagal_tanpa_nama(): void
    {
        $response = $this->actingAs($this->owner)->post('/kategori', [
            'description' => 'Tanpa nama',
        ]);

        $response->assertSessionHasErrors('name');
    }

    public function test_tambah_kategori_gagal_bila_nama_duplikat(): void
    {
        Category::factory()->create(['name' => 'Makanan']);

        $response = $this->actingAs($this->owner)->post('/kategori', [
            'name' => 'Makanan',
        ]);

        $response->assertSessionHasErrors('name');
    }

    public function test_kasir_tidak_bisa_tambah_kategori(): void
    {
        $response = $this->actingAs($this->kasir)->post('/kategori', [
            'name' => 'Dilarang',
        ]);

        $response->assertForbidden();
    }

    public function test_owner_bisa_tambah_produk(): void
    {
        $category = Category::factory()->create();
        $unit = Unit::factory()->create();

        $response = $this->actingAs($this->owner)->post('/produk', [
            'category_id' => $category->id,
            'unit_id' => $unit->id,
            'name' => 'Kopi Gula Aren',
            'sku' => 'KOPI-001',
            'purchase_price' => 8000,
            'selling_price' => 12000,
            'stock' => 10,
            'min_stock' => 5,
        ]);

        $response->assertRedirect('/produk');
        $this->assertDatabaseHas('products', ['sku' => 'KOPI-001']);
    }

    public function test_tambah_produk_gagal_bila_harga_negatif(): void
    {
        $category = Category::factory()->create();
        $unit = Unit::factory()->create();

        $response = $this->actingAs($this->owner)->post('/produk', [
            'category_id' => $category->id,
            'unit_id' => $unit->id,
            'name' => 'Produk Rusak',
            'sku' => 'RUSAK-001',
            'purchase_price' => -100,
            'selling_price' => 1000,
        ]);

        $response->assertSessionHasErrors('purchase_price');
    }

    public function test_hapus_kategori_yang_dipakai_produk_ditolak(): void
    {
        $product = Product::factory()->create();

        $response = $this->actingAs($this->owner)
            ->delete('/kategori/'.$product->category_id);

        $response->assertRedirect('/kategori');
        $this->assertDatabaseHas('categories', ['id' => $product->category_id]);
    }

    public function test_pencarian_produk_mengembalikan_hasil_cocok(): void
    {
        Product::factory()->create(['name' => 'Kopi Gula Aren', 'sku' => 'KOPI-001']);
        Product::factory()->create(['name' => 'Teh Melati', 'sku' => 'TEH-001']);

        $response = $this->actingAs($this->owner)->get('/produk?search=Kopi');

        $response->assertOk();
        $response->assertInertia(fn ($page) => $page
            ->component('MasterData/Product/Index')
            ->where('products.data.0.name', 'Kopi Gula Aren'));
    }
}
