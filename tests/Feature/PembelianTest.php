<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\Purchase;
use App\Models\Supplier;
use App\Models\User;
use App\Models\Warehouse;
use App\Services\PurchaseService;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PembelianTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private User $kasir;

    private Supplier $supplier;

    private Warehouse $gudang;

    private Product $kopi;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
        $this->owner = User::factory()->create();
        $this->owner->assignRole('owner');
        $this->kasir = User::factory()->create();
        $this->kasir->assignRole('kasir');
        $this->supplier = Supplier::factory()->create();
        $this->gudang = Warehouse::factory()->create(['name' => 'Gudang Utama']);
        $this->kopi = Product::factory()->create(['stock' => 10, 'purchase_price' => 8000]);
        $this->kopi->warehouses()->attach($this->gudang->id, ['stock' => 10, 'min_stock' => 5]);
    }

    private function poPayload(array $overrides = []): array
    {
        return array_merge([
            'supplier_id' => $this->supplier->id,
            'warehouse_id' => $this->gudang->id,
            'purchase_date' => '2026-12-03',
            'due_date' => '2026-12-17',
            'discount_amount' => 0,
            'tax_percent' => 0,
            'items' => [['product_id' => $this->kopi->id, 'qty' => 10, 'purchase_price' => 8000]],
        ], $overrides);
    }

    private function makeOrderedPo(): Purchase
    {
        $service = app(PurchaseService::class);
        $purchase = $service->createPurchase($this->owner->id, $this->poPayload());

        return $service->orderPurchase($this->owner->id, $purchase);
    }

    public function test_owner_bisa_buka_daftar_dan_detail_pembelian(): void
    {
        $purchase = $this->makeOrderedPo();

        $this->actingAs($this->owner)->get('/pembelian')->assertOk();
        $this->actingAs($this->owner)->get('/pembelian/'.$purchase->id)->assertOk();
        $this->actingAs($this->owner)->get('/pembelian/buat')->assertOk();
    }

    public function test_kasir_tidak_bisa_buka_pembelian(): void
    {
        $this->actingAs($this->kasir)->get('/pembelian')->assertForbidden();
        $this->actingAs($this->kasir)->get('/pembelian/buat')->assertForbidden();
    }

    public function test_owner_bisa_buat_po_draf(): void
    {
        $response = $this->actingAs($this->owner)->post('/pembelian', $this->poPayload());

        $response->assertRedirect();
        $this->assertDatabaseHas('purchases', ['status' => 'draft', 'total' => 80000]);
        $this->assertDatabaseHas('purchase_items', ['qty_ordered' => 10, 'qty_received' => 0]);
    }

    public function test_buat_po_menolak_jatuh_tempo_sebelum_tanggal_po(): void
    {
        $response = $this->actingAs($this->owner)->post('/pembelian', $this->poPayload([
            'due_date' => '2026-12-01',
        ]));

        $response->assertSessionHasErrors('due_date');
        $this->assertDatabaseCount('purchases', 0);
    }

    public function test_owner_bisa_pesan_dan_batalkan_po(): void
    {
        $service = app(PurchaseService::class);
        $purchase = $service->createPurchase($this->owner->id, $this->poPayload());

        $this->actingAs($this->owner)->post('/pembelian/'.$purchase->id.'/pesan')
            ->assertRedirect();
        $this->assertSame('dipesan', $purchase->fresh()->status);

        $this->actingAs($this->owner)->post('/pembelian/'.$purchase->id.'/batal')
            ->assertRedirect();
        $this->assertSame('dibatalkan', $purchase->fresh()->status);
    }

    public function test_kasir_tidak_bisa_pesan_po(): void
    {
        $service = app(PurchaseService::class);
        $purchase = $service->createPurchase($this->owner->id, $this->poPayload());

        $this->actingAs($this->kasir)->post('/pembelian/'.$purchase->id.'/pesan')
            ->assertForbidden();
        $this->assertSame('draft', $purchase->fresh()->status);
    }

    public function test_owner_bisa_terima_barang_lewat_form(): void
    {
        $purchase = $this->makeOrderedPo();

        $this->actingAs($this->owner)->get('/pembelian/'.$purchase->id.'/terima')->assertOk();

        $response = $this->actingAs($this->owner)->post('/pembelian/'.$purchase->id.'/terima', [
            'items' => [['purchase_item_id' => $purchase->items[0]->id, 'qty' => 6]],
            'notes' => 'Sebagian dulu',
        ]);

        $response->assertRedirect();
        $this->assertSame('diterima_sebagian', $purchase->fresh()->status);
        $this->assertSame(16, (int) $this->kopi->fresh()->stock);
        $this->assertDatabaseHas('purchase_receipts', ['purchase_id' => $purchase->id]);
        $this->assertDatabaseHas('purchase_receipt_items', ['qty' => 6]);
    }

    public function test_terima_barang_melebihi_pesanan_gagal_validasi(): void
    {
        $purchase = $this->makeOrderedPo();

        $response = $this->actingAs($this->owner)->post('/pembelian/'.$purchase->id.'/terima', [
            'items' => [['purchase_item_id' => $purchase->items[0]->id, 'qty' => 99]],
        ]);

        $response->assertSessionHasErrors('items');
        $this->assertSame(10, (int) $this->kopi->fresh()->stock);
    }
}
