<?php

namespace Tests\Unit;

use App\Models\Product;
use App\Models\Purchase;
use App\Models\StockMovement;
use App\Models\Supplier;
use App\Models\User;
use App\Models\Warehouse;
use App\Services\PurchaseService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class PurchaseServiceTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private Supplier $supplier;

    private Warehouse $gudang;

    private Product $kopi;

    private Product $gula;

    private PurchaseService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->owner = User::factory()->create();
        $this->supplier = Supplier::factory()->create();
        $this->gudang = Warehouse::factory()->create(['name' => 'Gudang Utama']);
        $this->kopi = Product::factory()->create(['stock' => 10, 'purchase_price' => 8000]);
        $this->gula = Product::factory()->create(['stock' => 5, 'purchase_price' => 17000]);
        $this->kopi->warehouses()->attach($this->gudang->id, ['stock' => 10, 'min_stock' => 5]);
        $this->gula->warehouses()->attach($this->gudang->id, ['stock' => 5, 'min_stock' => 5]);
        $this->service = app(PurchaseService::class);
    }

    private function poPayload(array $overrides = []): array
    {
        return array_merge([
            'supplier_id' => $this->supplier->id,
            'warehouse_id' => $this->gudang->id,
            'purchase_date' => '2026-12-03',
            'due_date' => '2026-12-17',
            'discount_amount' => 5000,
            'tax_percent' => 11,
            'items' => [
                ['product_id' => $this->kopi->id, 'qty' => 10, 'purchase_price' => 8000, 'discount_amount' => 0],
                ['product_id' => $this->gula->id, 'qty' => 5, 'purchase_price' => 17000, 'discount_amount' => 2000],
            ],
        ], $overrides);
    }

    public function test_buat_po_menghitung_total_diskon_dan_pajak(): void
    {
        $purchase = $this->service->createPurchase($this->owner->id, $this->poPayload());

        // Subtotal: (10x8000) + (5x17000 - 2000) = 80000 + 83000 = 163000.
        // Diskon global 5000, pajak 11% dari 158000 = 17380. Total 175380.
        $this->assertSame('draft', $purchase->status);
        $this->assertEquals(163000, (float) $purchase->subtotal);
        $this->assertEquals(17380, (float) $purchase->tax_amount);
        $this->assertEquals(175380, (float) $purchase->total);
        $this->assertEquals(175380, $purchase->remainingAmount());
        $this->assertCount(2, $purchase->items);
        $this->assertStringStartsWith('PO-'.now()->format('Ymd').'-', $purchase->number);
    }

    public function test_buat_po_menolak_diskon_global_melebihi_subtotal(): void
    {
        $this->expectException(ValidationException::class);

        $this->service->createPurchase($this->owner->id, $this->poPayload(['discount_amount' => 999999]));
    }

    public function test_buat_po_menolak_produk_yang_sama_dua_kali(): void
    {
        $this->expectException(ValidationException::class);

        $this->service->createPurchase($this->owner->id, $this->poPayload([
            'items' => [
                ['product_id' => $this->kopi->id, 'qty' => 1, 'purchase_price' => 8000],
                ['product_id' => $this->kopi->id, 'qty' => 1, 'purchase_price' => 8000],
            ],
        ]));
    }

    public function test_pesan_po_hanya_dari_draf(): void
    {
        $purchase = $this->service->createPurchase($this->owner->id, $this->poPayload());

        $ordered = $this->service->orderPurchase($this->owner->id, $purchase);

        $this->assertSame('dipesan', $ordered->status);
        $this->assertNotNull($ordered->ordered_at);

        $this->expectException(ValidationException::class);
        $this->service->orderPurchase($this->owner->id, $ordered);
    }

    public function test_terima_barang_menambah_stok_dan_mutasi(): void
    {
        $purchase = $this->service->createPurchase($this->owner->id, $this->poPayload());
        $this->service->orderPurchase($this->owner->id, $purchase);

        $receipt = $this->service->receivePurchase($this->owner->id, $purchase->fresh(), [
            ['purchase_item_id' => $purchase->items[0]->id, 'qty' => 10],
        ]);

        $this->assertStringStartsWith('TRM-'.now()->format('Ymd').'-', $receipt->number);
        $this->assertSame('diterima_sebagian', $purchase->fresh()->status);
        $this->assertSame(20, (int) $this->kopi->fresh()->stock);
        $this->assertDatabaseHas('stock_movements', [
            'product_id' => $this->kopi->id,
            'type' => StockMovement::TYPE_PURCHASE,
            'qty_change' => 10,
            'stock_after' => 20,
        ]);
        $this->assertSame(5, (int) $this->gula->fresh()->stock);

        $this->service->receivePurchase($this->owner->id, $purchase->fresh(), [
            ['purchase_item_id' => $purchase->items[1]->id, 'qty' => 5],
        ]);

        $this->assertSame('diterima', $purchase->fresh()->status);
        $this->assertSame(10, (int) $this->gula->fresh()->stock);
    }

    public function test_terima_barang_melebihi_pesanan_ditolak(): void
    {
        $purchase = $this->service->createPurchase($this->owner->id, $this->poPayload());
        $this->service->orderPurchase($this->owner->id, $purchase);

        $this->expectException(ValidationException::class);

        $this->service->receivePurchase($this->owner->id, $purchase->fresh(), [
            ['purchase_item_id' => $purchase->items[0]->id, 'qty' => 11],
        ]);
    }

    public function test_terima_barang_po_draf_ditolak(): void
    {
        $purchase = $this->service->createPurchase($this->owner->id, $this->poPayload());

        $this->expectException(ValidationException::class);

        $this->service->receivePurchase($this->owner->id, $purchase, [
            ['purchase_item_id' => $purchase->items[0]->id, 'qty' => 1],
        ]);
    }

    public function test_bayar_hutang_mengurangi_sisa_sampai_lunas(): void
    {
        $purchase = $this->service->createPurchase($this->owner->id, $this->poPayload());

        $this->service->recordPayment($this->owner->id, $purchase->fresh(), [
            'payment_date' => '2026-12-03',
            'amount' => 100000,
            'method' => 'transfer',
            'reference' => 'TRF-001',
        ]);

        $fresh = $purchase->fresh();
        $this->assertEquals(100000, (float) $fresh->paid_amount);
        $this->assertEquals(75380, $fresh->remainingAmount());
        $this->assertFalse($fresh->isPaid());

        $this->service->recordPayment($this->owner->id, $fresh, [
            'payment_date' => '2026-12-03',
            'amount' => 75380,
            'method' => 'tunai',
        ]);

        $this->assertTrue($purchase->fresh()->isPaid());
    }

    public function test_bayar_melebihi_sisa_hutang_ditolak(): void
    {
        $purchase = $this->service->createPurchase($this->owner->id, $this->poPayload());

        $this->expectException(ValidationException::class);

        $this->service->recordPayment($this->owner->id, $purchase, [
            'payment_date' => '2026-12-03',
            'amount' => 999999,
            'method' => 'tunai',
        ]);
    }

    public function test_batal_po_draf_bisa_dan_po_diterima_tidak_bisa(): void
    {
        $purchase = $this->service->createPurchase($this->owner->id, $this->poPayload());

        $cancelled = $this->service->cancelPurchase($purchase);

        $this->assertSame('dibatalkan', $cancelled->status);

        $purchase2 = $this->service->createPurchase($this->owner->id, $this->poPayload());
        $this->service->orderPurchase($this->owner->id, $purchase2);
        $this->service->receivePurchase($this->owner->id, $purchase2->fresh(), [
            ['purchase_item_id' => $purchase2->items[0]->id, 'qty' => 10],
        ]);

        $this->expectException(ValidationException::class);
        $this->service->cancelPurchase($purchase2->fresh());
    }

    public function test_po_jatuh_tempo_terdeteksi_bila_lewat_tanggal(): void
    {
        $purchase = $this->service->createPurchase($this->owner->id, $this->poPayload([
            'due_date' => '2026-12-01',
        ]));

        $this->assertTrue($purchase->isOverdue());

        $purchase->update(['due_date' => '2026-12-31']);

        $this->assertFalse($purchase->fresh()->isOverdue());
    }
}
