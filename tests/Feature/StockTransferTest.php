<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\StockTransfer;
use App\Models\User;
use App\Models\Warehouse;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StockTransferTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private User $kasir;

    private Warehouse $utama;

    private Warehouse $cabang;

    private Product $kopi;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
        $this->owner = User::factory()->create();
        $this->owner->assignRole('owner');
        $this->kasir = User::factory()->create();
        $this->kasir->assignRole('kasir');
        $this->utama = Warehouse::factory()->create(['name' => 'Gudang Utama']);
        $this->cabang = Warehouse::factory()->create(['name' => 'Gudang Cabang']);
        $this->kopi = Product::factory()->create(['stock' => 50]);
        $this->kopi->warehouses()->attach($this->utama->id, ['stock' => 50, 'min_stock' => 5]);
    }

    private function transferPayload(array $overrides = []): array
    {
        return array_merge([
            'from_warehouse_id' => $this->utama->id,
            'to_warehouse_id' => $this->cabang->id,
            'items' => [['product_id' => $this->kopi->id, 'qty' => 10]],
            'notes' => 'Restock cabang',
        ], $overrides);
    }

    public function test_owner_bisa_buat_transfer_draf(): void
    {
        $response = $this->actingAs($this->owner)->post('/transfer', $this->transferPayload());

        $response->assertRedirect();
        $this->assertDatabaseHas('stock_transfers', ['status' => 'draft']);
        $this->assertDatabaseHas('stock_transfer_items', ['qty' => 10]);
    }

    public function test_kasir_tidak_bisa_buat_transfer(): void
    {
        $this->actingAs($this->kasir)
            ->post('/transfer', $this->transferPayload())
            ->assertForbidden();
    }

    public function test_transfer_gudang_sama_ditolak(): void
    {
        $response = $this->actingAs($this->owner)->post('/transfer', $this->transferPayload([
            'to_warehouse_id' => $this->utama->id,
        ]));

        $response->assertSessionHasErrors('to_warehouse_id');
        $this->assertDatabaseCount('stock_transfers', 0);
    }

    public function test_kirim_lalu_terima_transfer_lewat_http(): void
    {
        $this->actingAs($this->owner)->post('/transfer', $this->transferPayload());
        $transfer = StockTransfer::first();

        $this->actingAs($this->owner)->post("/transfer/{$transfer->id}/kirim")->assertRedirect();
        $this->assertSame('dikirim', $transfer->fresh()->status);
        $this->assertSame(40, $this->kopi->fresh()->stock);

        $this->actingAs($this->owner)->post("/transfer/{$transfer->id}/terima")->assertRedirect();
        $this->assertSame('diterima', $transfer->fresh()->status);
        $this->assertSame(50, $this->kopi->fresh()->stock);
        $this->assertSame(10, $this->cabang->fresh()->products()->where('product_id', $this->kopi->id)->first()->pivot->stock);
    }

    public function test_kirim_transfer_stok_tidak_cukup_gagal(): void
    {
        $this->actingAs($this->owner)->post('/transfer', $this->transferPayload([
            'items' => [['product_id' => $this->kopi->id, 'qty' => 999]],
        ]));
        $transfer = StockTransfer::first();

        $response = $this->actingAs($this->owner)->post("/transfer/{$transfer->id}/kirim");

        $response->assertSessionHasErrors('qty');
        $this->assertSame('draft', $transfer->fresh()->status);
    }

    public function test_batal_transfer_yang_sudah_dikirim_mengembalikan_stok(): void
    {
        $this->actingAs($this->owner)->post('/transfer', $this->transferPayload());
        $transfer = StockTransfer::first();

        $this->actingAs($this->owner)->post("/transfer/{$transfer->id}/kirim");
        $this->assertSame(40, $this->kopi->fresh()->stock);

        $this->actingAs($this->owner)->post("/transfer/{$transfer->id}/batal")->assertRedirect();
        $this->assertSame('dibatalkan', $transfer->fresh()->status);
        $this->assertSame(50, $this->kopi->fresh()->stock);
    }

    public function test_terima_transfer_yang_masih_draf_ditolak(): void
    {
        $this->actingAs($this->owner)->post('/transfer', $this->transferPayload());
        $transfer = StockTransfer::first();

        $response = $this->actingAs($this->owner)->post("/transfer/{$transfer->id}/terima");

        $response->assertSessionHasErrors('transfer');
        $this->assertSame('draft', $transfer->fresh()->status);
    }

    public function test_halaman_daftar_dan_detail_transfer_bisa_dibuka(): void
    {
        $this->actingAs($this->owner)->post('/transfer', $this->transferPayload());
        $transfer = StockTransfer::first();

        $this->actingAs($this->owner)->get('/transfer')->assertOk();
        $this->actingAs($this->owner)->get("/transfer/{$transfer->id}")
            ->assertOk()
            ->assertInertia(fn ($page) => $page->component('Transfer/Show'));
        $this->actingAs($this->kasir)->get('/transfer')->assertOk();
    }
}
