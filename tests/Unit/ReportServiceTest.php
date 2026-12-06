<?php

namespace Tests\Unit;

use App\Models\Category;
use App\Models\Outlet;
use App\Models\Payment;
use App\Models\Product;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\User;
use App\Services\ReportService;
use App\Services\SaleService;
use App\Services\ShiftService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReportServiceTest extends TestCase
{
    use RefreshDatabase;

    private ReportService $reports;

    private Outlet $outlet;

    private User $kasir1;

    private User $kasir2;

    private Product $kopi;

    private Product $teh;

    protected function setUp(): void
    {
        parent::setUp();
        $this->reports = app(ReportService::class);
        $this->outlet = Outlet::factory()->create();
        $this->kasir1 = User::factory()->create(['name' => 'Kasir Satu']);
        $this->kasir2 = User::factory()->create(['name' => 'Kasir Dua']);

        $minuman = Category::factory()->create(['name' => 'Minuman']);
        $this->kopi = Product::factory()->create([
            'category_id' => $minuman->id,
            'name' => 'Kopi',
            'purchase_price' => 6000,
            'selling_price' => 10000,
            'stock' => 100,
        ]);
        $this->teh = Product::factory()->create([
            'category_id' => $minuman->id,
            'name' => 'Teh',
            'purchase_price' => 15000,
            'selling_price' => 25000,
            'stock' => 100,
        ]);

        $this->seedSales();
    }

    private function makeSale(User $kasir, array $items, string $status = 'completed', ?string $completedAt = null): Sale
    {
        $subtotal = collect($items)->sum(fn ($i) => $i['subtotal']);
        $sale = Sale::factory()->create([
            'outlet_id' => $this->outlet->id,
            'user_id' => $kasir->id,
            'status' => $status,
            'subtotal' => $subtotal,
            'discount_total' => 0,
            'tax_total' => round($subtotal * 0.11, 2),
            'grand_total' => round($subtotal * 1.11, 2),
            'paid_total' => round($subtotal * 1.11, 2),
            'completed_at' => $completedAt ?? now(),
        ]);

        foreach ($items as $item) {
            SaleItem::factory()->create(array_merge(['sale_id' => $sale->id], $item));
        }

        return $sale;
    }

    private function seedSales(): void
    {
        $today = now()->toDateString();

        // Transaksi 1 (kasir 1): kopi 2x10.000 + teh 1x25.000 = 45.000, HPP 27.000
        $sale1 = $this->makeSale($this->kasir1, [
            ['product_id' => $this->kopi->id, 'product_name' => 'Kopi', 'price' => 10000, 'cost' => 6000, 'qty' => 2, 'subtotal' => 20000],
            ['product_id' => $this->teh->id, 'product_name' => 'Teh', 'price' => 25000, 'cost' => 15000, 'qty' => 1, 'subtotal' => 25000],
        ]);
        Payment::factory()->create(['sale_id' => $sale1->id, 'method' => 'tunai', 'amount' => 49950]);

        // Transaksi 2 (kasir 2): kopi 1x10.000 = 10.000, HPP 6.000
        $sale2 = $this->makeSale($this->kasir2, [
            ['product_id' => $this->kopi->id, 'product_name' => 'Kopi', 'price' => 10000, 'cost' => 6000, 'qty' => 1, 'subtotal' => 10000],
        ]);
        Payment::factory()->create(['sale_id' => $sale2->id, 'method' => 'qris', 'amount' => 11100]);

        // Transaksi ditahan: tidak boleh masuk laporan
        $this->makeSale($this->kasir1, [
            ['product_id' => $this->kopi->id, 'product_name' => 'Kopi', 'price' => 10000, 'cost' => 6000, 'qty' => 5, 'subtotal' => 50000],
        ], 'held', $today);

        // Transaksi bulan lalu: tidak masuk filter hari ini
        $this->makeSale($this->kasir1, [
            ['product_id' => $this->kopi->id, 'product_name' => 'Kopi', 'price' => 10000, 'cost' => 6000, 'qty' => 1, 'subtotal' => 10000],
        ], 'completed', now()->subMonth()->toDateString());
    }

    private function todayFilters(): array
    {
        $today = now()->toDateString();

        return ['dari' => $today, 'sampai' => $today];
    }

    public function test_ringkasan_menghitung_omzet_hpp_dan_laba(): void
    {
        $summary = $this->reports->summary($this->todayFilters());

        $this->assertSame(2, $summary['transaksi']);
        $this->assertSame(61050.0, $summary['omzet']);
        $this->assertSame(30525.0, $summary['rata_rata_transaksi']);
        $this->assertSame(55000.0, $summary['pendapatan_bersih']);
        $this->assertSame(33000.0, $summary['hpp']);
        $this->assertSame(4, $summary['item_terjual']);
        $this->assertSame(22000.0, $summary['laba_kotor']);
        $this->assertSame(40.0, $summary['margin_persen']);
    }

    public function test_ringkasan_kosong_bila_tidak_ada_transaksi(): void
    {
        $summary = $this->reports->summary(['dari' => '2020-01-01', 'sampai' => '2020-01-31']);

        $this->assertSame(0, $summary['transaksi']);
        $this->assertSame(0.0, $summary['omzet']);
        $this->assertSame(0.0, $summary['laba_kotor']);
        $this->assertSame(0.0, $summary['margin_persen']);
    }

    public function test_laporan_per_hari_hanya_transaksi_selesai(): void
    {
        $rows = $this->reports->byDay($this->todayFilters());

        $this->assertCount(1, $rows);
        $this->assertSame(2, $rows[0]['transaksi']);
        $this->assertSame(61050.0, $rows[0]['omzet']);
        $this->assertSame(22000.0, $rows[0]['laba_kotor']);
    }

    public function test_produk_terlaris_diurutkan_qty(): void
    {
        $rows = $this->reports->byProduct($this->todayFilters());

        $this->assertCount(2, $rows);
        $this->assertSame('Kopi', $rows[0]['product_name']);
        $this->assertSame(3, $rows[0]['qty']);
        $this->assertSame(30000.0, $rows[0]['omzet']);
        $this->assertSame(12000.0, $rows[0]['laba_kotor']);
        $this->assertSame('Teh', $rows[1]['product_name']);
        $this->assertSame(10000.0, $rows[1]['laba_kotor']);
    }

    public function test_laporan_per_kategori_menggabungkan_produk(): void
    {
        $rows = $this->reports->byCategory($this->todayFilters());

        $this->assertCount(1, $rows);
        $this->assertSame('Minuman', $rows[0]['kategori']);
        $this->assertSame(4, $rows[0]['qty']);
        $this->assertSame(55000.0, $rows[0]['omzet']);
        $this->assertSame(22000.0, $rows[0]['laba_kotor']);
    }

    public function test_laporan_per_kasir_memisahkan_omzet(): void
    {
        $rows = $this->reports->byCashier($this->todayFilters());

        $this->assertCount(2, $rows);
        $this->assertSame('Kasir Satu', $rows[0]['kasir']);
        $this->assertSame(49950.0, $rows[0]['omzet']);
        $this->assertSame('Kasir Dua', $rows[1]['kasir']);
        $this->assertSame(11100.0, $rows[1]['omzet']);
    }

    public function test_laporan_per_metode_bayar_menjumlahkan_pembayaran(): void
    {
        $rows = $this->reports->byPaymentMethod($this->todayFilters());

        $this->assertCount(2, $rows);
        $byMethod = collect($rows)->keyBy('method');
        $this->assertSame(49950.0, $byMethod['tunai']['total']);
        $this->assertSame(11100.0, $byMethod['qris']['total']);
    }

    public function test_filter_outlet_mengeluarkan_outlet_lain(): void
    {
        $otherOutlet = Outlet::factory()->create();
        Sale::factory()->create([
            'outlet_id' => $otherOutlet->id,
            'user_id' => $this->kasir1->id,
            'status' => 'completed',
            'subtotal' => 100000,
            'grand_total' => 111000,
            'completed_at' => now(),
        ]);

        $summary = $this->reports->summary(array_merge(
            $this->todayFilters(),
            ['outlet_id' => $this->outlet->id]
        ));

        $this->assertSame(2, $summary['transaksi']);
    }

    public function test_checkout_menyimpan_cost_dari_harga_beli(): void
    {
        app(ShiftService::class)->openShift($this->kasir1->id, $this->outlet->id, 100000);

        $sale = app(SaleService::class)->checkout($this->kasir1->id, [
            'outlet_id' => $this->outlet->id,
            'items' => [['product_id' => $this->kopi->id, 'qty' => 1, 'discount' => 0]],
            'payments' => [['method' => 'tunai', 'amount' => 20000]],
        ]);

        $this->assertSame(6000.0, (float) $sale->items->first()->cost);
    }
}
