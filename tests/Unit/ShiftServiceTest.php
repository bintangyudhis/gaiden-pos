<?php

namespace Tests\Unit;

use App\Models\Outlet;
use App\Models\Product;
use App\Models\Sale;
use App\Models\Shift;
use App\Models\User;
use App\Services\SaleService;
use App\Services\ShiftService;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class ShiftServiceTest extends TestCase
{
    use RefreshDatabase;

    private ShiftService $shifts;

    private User $kasir;

    private Outlet $outlet;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
        $this->shifts = app(ShiftService::class);
        $this->kasir = User::factory()->create();
        $this->outlet = Outlet::factory()->create();
    }

    public function test_buka_shift_menyimpan_modal_awal(): void
    {
        $shift = $this->shifts->openShift($this->kasir->id, $this->outlet->id, 150000, 'Shift pagi');

        $this->assertTrue($shift->isOpen());
        $this->assertSame(150000.0, (float) $shift->opening_cash);
        $this->assertSame('Shift pagi', $shift->notes);
        $this->assertNull($shift->closed_at);
    }

    public function test_buka_shift_kedua_selagi_masih_terbuka_ditolak(): void
    {
        $this->shifts->openShift($this->kasir->id, $this->outlet->id, 100000);

        $this->expectException(ValidationException::class);
        $this->shifts->openShift($this->kasir->id, $this->outlet->id, 100000);
    }

    public function test_tutup_shift_menghitung_kas_tunai_yang_diharapkan(): void
    {
        $shift = $this->shifts->openShift($this->kasir->id, $this->outlet->id, 100000);

        $kopi = Product::factory()->create(['selling_price' => 12000, 'stock' => 10]);

        app(SaleService::class)->checkout($this->kasir->id, [
            'outlet_id' => $this->outlet->id,
            'items' => [['product_id' => $kopi->id, 'qty' => 2, 'discount' => 0]],
            'tax_enabled' => false,
            'payments' => [['method' => 'tunai', 'amount' => 24000]],
        ]);

        app(SaleService::class)->checkout($this->kasir->id, [
            'outlet_id' => $this->outlet->id,
            'items' => [['product_id' => $kopi->id, 'qty' => 1, 'discount' => 0]],
            'tax_enabled' => false,
            'payments' => [['method' => 'qris', 'amount' => 12000]],
        ]);

        $closed = $this->shifts->closeShift($shift, 125000);

        $this->assertSame(Shift::STATUS_CLOSED, $closed->status);
        $this->assertSame(124000.0, (float) $closed->expected_cash);
        $this->assertSame(125000.0, (float) $closed->closing_cash);
        $this->assertSame(1000.0, (float) $closed->difference);
        $this->assertNotNull($closed->closed_at);
    }

    public function test_pembayaran_non_tunai_tidak_masuk_kas_yang_diharapkan(): void
    {
        $shift = $this->shifts->openShift($this->kasir->id, $this->outlet->id, 50000);

        $kopi = Product::factory()->create(['selling_price' => 10000, 'stock' => 5]);

        app(SaleService::class)->checkout($this->kasir->id, [
            'outlet_id' => $this->outlet->id,
            'items' => [['product_id' => $kopi->id, 'qty' => 1, 'discount' => 0]],
            'tax_enabled' => false,
            'payments' => [['method' => 'transfer', 'amount' => 10000]],
        ]);

        $this->assertSame(50000.0, $this->shifts->expectedCash($shift));
    }

    public function test_transaksi_batal_tidak_masuk_kas_yang_diharapkan(): void
    {
        $shift = $this->shifts->openShift($this->kasir->id, $this->outlet->id, 50000);

        $kopi = Product::factory()->create(['selling_price' => 10000, 'stock' => 5]);

        $sale = app(SaleService::class)->checkout($this->kasir->id, [
            'outlet_id' => $this->outlet->id,
            'items' => [['product_id' => $kopi->id, 'qty' => 1, 'discount' => 0]],
            'tax_enabled' => false,
            'payments' => [['method' => 'tunai', 'amount' => 10000]],
        ]);

        app(SaleService::class)->void($this->kasir->id, $sale, 'Salah input');

        $this->assertSame(50000.0, $this->shifts->expectedCash($shift));
    }

    public function test_tutup_shift_yang_sudah_tertutup_ditolak(): void
    {
        $shift = $this->shifts->openShift($this->kasir->id, $this->outlet->id, 50000);
        $this->shifts->closeShift($shift, 50000);

        $this->expectException(ValidationException::class);
        $this->shifts->closeShift($shift->fresh(), 50000);
    }

    public function test_current_shift_mengembalikan_shift_terbuka(): void
    {
        $this->assertNull($this->shifts->currentShift($this->kasir->id));

        $shift = $this->shifts->openShift($this->kasir->id, $this->outlet->id, 50000);

        $this->assertTrue($this->shifts->currentShift($this->kasir->id)->is($shift));

        $this->shifts->closeShift($shift, 50000);

        $this->assertNull($this->shifts->currentShift($this->kasir->id));
    }

    public function test_transaksi_dengan_shift_di_outlet_lain_ditolak(): void
    {
        $outletLain = Outlet::factory()->create();
        $this->shifts->openShift($this->kasir->id, $this->outlet->id, 50000);

        $kopi = Product::factory()->create(['selling_price' => 10000, 'stock' => 5]);

        $this->expectException(ValidationException::class);

        app(SaleService::class)->checkout($this->kasir->id, [
            'outlet_id' => $outletLain->id,
            'items' => [['product_id' => $kopi->id, 'qty' => 1, 'discount' => 0]],
            'tax_enabled' => false,
            'payments' => [['method' => 'tunai', 'amount' => 10000]],
        ]);
    }

    public function test_pemilik_bisa_checkout_tanpa_shift(): void
    {
        $owner = User::factory()->create();
        $owner->assignRole('owner');
        $kopi = Product::factory()->create(['selling_price' => 10000, 'stock' => 5]);

        $sale = app(SaleService::class)->checkout($owner->id, [
            'outlet_id' => $this->outlet->id,
            'items' => [['product_id' => $kopi->id, 'qty' => 1, 'discount' => 0]],
            'tax_enabled' => false,
            'payments' => [['method' => 'tunai', 'amount' => 10000]],
        ]);

        $this->assertSame(Sale::STATUS_COMPLETED, $sale->status);
    }
}
