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
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class HutangTest extends TestCase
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
    }

    private function makePo(float $totalQty = 10): Purchase
    {
        $service = app(PurchaseService::class);

        return $service->createPurchase($this->owner->id, [
            'supplier_id' => $this->supplier->id,
            'warehouse_id' => $this->gudang->id,
            'purchase_date' => '2026-12-03',
            'due_date' => '2026-12-17',
            'discount_amount' => 0,
            'tax_percent' => 0,
            'items' => [['product_id' => $this->kopi->id, 'qty' => (int) $totalQty, 'purchase_price' => 8000]],
        ]);
    }

    public function test_daftar_hutang_hanya_tampil_po_belum_lunas(): void
    {
        $berhutang = $this->makePo();
        app(PurchaseService::class)->orderPurchase($this->owner->id, $berhutang);

        $lunas = $this->makePo(5);
        app(PurchaseService::class)->recordPayment($this->owner->id, $lunas->fresh(), [
            'payment_date' => '2026-12-03',
            'amount' => 40000,
            'method' => 'tunai',
        ]);

        $response = $this->actingAs($this->owner)->get('/hutang');

        $response->assertOk();
        $response->assertSee($berhutang->number);
        $response->assertDontSee($lunas->number);
    }

    public function test_daftar_hutang_menampilkan_ringkasan_total(): void
    {
        $purchase = $this->makePo();
        app(PurchaseService::class)->orderPurchase($this->owner->id, $purchase);

        $response = $this->actingAs($this->owner)->get('/hutang');

        $response->assertOk();
        $response->assertInertia(fn (Assert $page) => $page
            ->where('summary.po_count', 1)
            ->where('summary.total_remaining', 80000)
            ->where('summary.overdue_remaining', 0)
        );
    }

    public function test_kasir_tidak_bisa_buka_hutang(): void
    {
        $this->actingAs($this->kasir)->get('/hutang')->assertForbidden();
    }

    public function test_owner_bisa_bayar_hutang_lewat_form(): void
    {
        $purchase = $this->makePo();
        app(PurchaseService::class)->orderPurchase($this->owner->id, $purchase);

        $response = $this->actingAs($this->owner)->post('/pembelian/'.$purchase->id.'/bayar', [
            'payment_date' => '2026-12-03',
            'amount' => 50000,
            'method' => 'transfer',
            'reference' => 'Bukti-001',
        ]);

        $response->assertRedirect();
        $this->assertEquals(50000, (float) $purchase->fresh()->paid_amount);
        $this->assertDatabaseHas('purchase_payments', [
            'purchase_id' => $purchase->id,
            'amount' => 50000,
            'method' => 'transfer',
            'reference' => 'Bukti-001',
        ]);
    }

    public function test_bayar_melebihi_sisa_hutang_gagal_validasi(): void
    {
        $purchase = $this->makePo();
        app(PurchaseService::class)->orderPurchase($this->owner->id, $purchase);

        $response = $this->actingAs($this->owner)->post('/pembelian/'.$purchase->id.'/bayar', [
            'payment_date' => '2026-12-03',
            'amount' => 999999,
            'method' => 'tunai',
        ]);

        $response->assertSessionHasErrors('amount');
        $this->assertEquals(0, (float) $purchase->fresh()->paid_amount);
    }

    public function test_filter_jatuh_tempo_hanya_tampil_po_lewat_tanggal(): void
    {
        $lewat = $this->makePo();
        $lewat->update(['due_date' => '2026-12-01']);
        app(PurchaseService::class)->orderPurchase($this->owner->id, $lewat);

        $belum = $this->makePo(5);
        app(PurchaseService::class)->orderPurchase($this->owner->id, $belum);

        $response = $this->actingAs($this->owner)->get('/hutang?jatuh_tempo=1');

        $response->assertOk();
        $response->assertSee($lewat->number);
        $response->assertDontSee($belum->number);
    }
}
