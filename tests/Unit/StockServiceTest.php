<?php

namespace Tests\Unit;

use App\Models\Product;
use App\Models\StockMovement;
use App\Models\User;
use App\Models\Warehouse;
use App\Services\StockService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class StockServiceTest extends TestCase
{
    use RefreshDatabase;

    private StockService $service;

    private User $owner;

    private Warehouse $utama;

    private Warehouse $cabang;

    private Product $kopi;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = app(StockService::class);
        $this->owner = User::factory()->create();
        $this->utama = Warehouse::factory()->create(['name' => 'Gudang Utama']);
        $this->cabang = Warehouse::factory()->create(['name' => 'Gudang Cabang']);
        $this->kopi = Product::factory()->create(['name' => 'Kopi', 'stock' => 50]);
        $this->kopi->warehouses()->attach($this->utama->id, ['stock' => 50, 'min_stock' => 5]);
    }

    public function test_penyesuaian_menambah_stok_dan_mencatat_mutasi(): void
    {
        $movement = $this->service->adjustStock(
            $this->owner->id,
            $this->kopi,
            $this->utama,
            10,
            StockMovement::TYPE_ADJUSTMENT,
        );

        $this->assertSame(10, $movement->qty_change);
        $this->assertSame(50, $movement->stock_before);
        $this->assertSame(60, $movement->stock_after);
        $this->assertSame(60, $this->service->warehouseStock($this->kopi->fresh(), $this->utama));
        $this->assertSame(60, $this->kopi->fresh()->stock);
    }

    public function test_penyesuaian_negatif_melebihi_stok_ditolak(): void
    {
        $this->expectException(ValidationException::class);

        $this->service->adjustStock(
            $this->owner->id,
            $this->kopi,
            $this->utama,
            -60,
            StockMovement::TYPE_ADJUSTMENT,
        );
    }

    public function test_buat_dan_kirim_transfer_mengurangi_gudang_asal(): void
    {
        $transfer = $this->service->createTransfer($this->owner->id, [
            'from_warehouse_id' => $this->utama->id,
            'to_warehouse_id' => $this->cabang->id,
            'items' => [['product_id' => $this->kopi->id, 'qty' => 20]],
        ]);

        $this->assertSame('draft', $transfer->status);
        $this->assertSame(50, $this->service->warehouseStock($this->kopi, $this->utama));

        $this->service->sendTransfer($this->owner->id, $transfer);

        $this->assertSame('dikirim', $transfer->fresh()->status);
        $this->assertSame(30, $this->service->warehouseStock($this->kopi->fresh(), $this->utama));
        $this->assertSame(0, $this->service->warehouseStock($this->kopi->fresh(), $this->cabang));
        $this->assertSame(30, $this->kopi->fresh()->stock);

        $this->assertDatabaseHas('stock_movements', [
            'type' => StockMovement::TYPE_TRANSFER_OUT,
            'qty_change' => -20,
            'stock_before' => 50,
            'stock_after' => 30,
        ]);
    }

    public function test_terima_transfer_menambah_gudang_tujuan(): void
    {
        $transfer = $this->service->createTransfer($this->owner->id, [
            'from_warehouse_id' => $this->utama->id,
            'to_warehouse_id' => $this->cabang->id,
            'items' => [['product_id' => $this->kopi->id, 'qty' => 20]],
        ]);

        $this->service->sendTransfer($this->owner->id, $transfer);
        $this->service->receiveTransfer($this->owner->id, $transfer);

        $this->assertSame('diterima', $transfer->fresh()->status);
        $this->assertSame(20, $this->service->warehouseStock($this->kopi->fresh(), $this->cabang));
        $this->assertSame(50, $this->kopi->fresh()->stock);
    }

    public function test_batal_transfer_yang_sudah_dikirim_mengembalikan_stok(): void
    {
        $transfer = $this->service->createTransfer($this->owner->id, [
            'from_warehouse_id' => $this->utama->id,
            'to_warehouse_id' => $this->cabang->id,
            'items' => [['product_id' => $this->kopi->id, 'qty' => 20]],
        ]);

        $this->service->sendTransfer($this->owner->id, $transfer);
        $this->service->cancelTransfer($this->owner->id, $transfer);

        $this->assertSame('dibatalkan', $transfer->fresh()->status);
        $this->assertSame(50, $this->service->warehouseStock($this->kopi->fresh(), $this->utama));
        $this->assertSame(50, $this->kopi->fresh()->stock);
    }

    public function test_kirim_transfer_stok_tidak_cukup_ditolak(): void
    {
        $transfer = $this->service->createTransfer($this->owner->id, [
            'from_warehouse_id' => $this->utama->id,
            'to_warehouse_id' => $this->cabang->id,
            'items' => [['product_id' => $this->kopi->id, 'qty' => 999]],
        ]);

        $this->expectException(ValidationException::class);

        $this->service->sendTransfer($this->owner->id, $transfer);
    }

    public function test_buat_transfer_gudang_sama_ditolak(): void
    {
        $this->expectException(ValidationException::class);

        $this->service->createTransfer($this->owner->id, [
            'from_warehouse_id' => $this->utama->id,
            'to_warehouse_id' => $this->utama->id,
            'items' => [['product_id' => $this->kopi->id, 'qty' => 5]],
        ]);
    }

    public function test_selesaikan_opname_menyesuaikan_stok_ke_hasil_hitung(): void
    {
        $opname = $this->service->createOpname($this->owner->id, [
            'warehouse_id' => $this->utama->id,
            'product_ids' => [$this->kopi->id],
        ]);

        $this->assertSame(50, $opname->items->first()->recorded_stock);

        $this->service->completeOpname($this->owner->id, $opname, [
            ['product_id' => $this->kopi->id, 'counted_stock' => 47],
        ]);

        $this->assertSame('selesai', $opname->fresh()->status);
        $this->assertSame(47, $this->service->warehouseStock($this->kopi->fresh(), $this->utama));
        $this->assertSame(47, $this->kopi->fresh()->stock);

        $this->assertDatabaseHas('stock_movements', [
            'type' => StockMovement::TYPE_OPNAME,
            'qty_change' => -3,
            'stock_before' => 50,
            'stock_after' => 47,
        ]);
    }

    public function test_selesaikan_opname_tanpa_selisih_tidak_mengubah_stok(): void
    {
        $opname = $this->service->createOpname($this->owner->id, [
            'warehouse_id' => $this->utama->id,
            'product_ids' => [$this->kopi->id],
        ]);

        $this->service->completeOpname($this->owner->id, $opname, [
            ['product_id' => $this->kopi->id, 'counted_stock' => 50],
        ]);

        $this->assertSame(50, $this->service->warehouseStock($this->kopi->fresh(), $this->utama));
        $this->assertDatabaseMissing('stock_movements', ['type' => StockMovement::TYPE_OPNAME]);
    }

    public function test_batal_opname_yang_sudah_selesai_ditolak(): void
    {
        $opname = $this->service->createOpname($this->owner->id, [
            'warehouse_id' => $this->utama->id,
            'product_ids' => [$this->kopi->id],
        ]);

        $this->service->completeOpname($this->owner->id, $opname, [
            ['product_id' => $this->kopi->id, 'counted_stock' => 50],
        ]);

        $this->expectException(ValidationException::class);

        $this->service->cancelOpname($opname);
    }
}
