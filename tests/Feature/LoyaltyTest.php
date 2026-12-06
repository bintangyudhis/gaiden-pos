<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Outlet;
use App\Models\Product;
use App\Models\Promo;
use App\Models\Sale;
use App\Models\User;
use App\Services\ShiftService;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LoyaltyTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private User $kasir;

    private Outlet $outlet;

    private Product $kopi;

    private Customer $member;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
        $this->owner = User::factory()->create();
        $this->owner->assignRole('owner');
        $this->kasir = User::factory()->create();
        $this->kasir->assignRole('kasir');
        $this->outlet = Outlet::factory()->create();
        $this->kopi = Product::factory()->create(['selling_price' => 100000, 'stock' => 10]);
        $this->member = Customer::factory()->create(['is_member' => true, 'points' => 100]);
        app(ShiftService::class)->openShift($this->kasir->id, $this->outlet->id, 100000);
        Promo::create([
            'code' => 'HEMAT10',
            'name' => 'Hemat 10%',
            'type' => 'persen',
            'value' => 10,
            'min_purchase' => 100000,
            'max_discount' => 50000,
            'is_active' => true,
        ]);
    }

    private function cartPayload(array $overrides = []): array
    {
        return array_merge([
            'outlet_id' => $this->outlet->id,
            'customer_id' => $this->member->id,
            'items' => [
                ['product_id' => $this->kopi->id, 'qty' => 2, 'discount' => 0],
            ],
            'global_discount_percent' => 0,
            'tax_mode' => 'exclusive',
            'tax_enabled' => true,
            'payments' => [
                ['method' => 'tunai', 'amount' => 200000],
            ],
        ], $overrides);
    }

    public function test_diskon_global_promo_dan_poin_dipotong_berurutan(): void
    {
        $response = $this->actingAs($this->kasir)->post('/kasir', $this->cartPayload([
            'global_discount_percent' => 10,
            'promo_code' => 'HEMAT10',
            'points_redeemed' => 50,
        ]));

        $sale = Sale::first();
        $this->assertNotNull($sale);
        $response->assertRedirect(route('penjualan.struk', $sale));

        // Subtotal 200.000, global 10% = 20.000, promo 10% dari 180.000
        // = 18.000, tukar 50 poin = 5.000, kena pajak 157.000,
        // PPN 17.270, grand total 174.270. Poin didapat 17.
        $this->assertSame(43000.0, (float) $sale->discount_total);
        $this->assertSame(18000.0, (float) $sale->promo_discount);
        $this->assertSame(50, $sale->points_redeemed);
        $this->assertSame(17270.0, (float) $sale->tax_total);
        $this->assertSame(174270.0, (float) $sale->grand_total);
        $this->assertSame(17, $sale->points_earned);
        $this->assertSame(67, $this->member->fresh()->points);
    }

    public function test_checkout_pakai_promo_dan_member_dapat_poin(): void
    {
        $response = $this->actingAs($this->kasir)->post('/kasir', $this->cartPayload([
            'promo_code' => 'HEMAT10',
        ]));

        $sale = Sale::first();
        $this->assertNotNull($sale);
        $response->assertRedirect(route('penjualan.struk', $sale));

        $this->assertSame('HEMAT10', $sale->promo_code);
        $this->assertSame(20000.0, (float) $sale->promo_discount);
        $this->assertSame(20000.0, (float) $sale->discount_total);
        $this->assertSame(199800.0, (float) $sale->grand_total);
        $this->assertSame(19, $sale->points_earned);
        $this->assertSame(119, $this->member->fresh()->points);
        $this->assertSame(1, Promo::where('code', 'HEMAT10')->first()->used_count);
        $this->assertDatabaseHas('point_transactions', [
            'customer_id' => $this->member->id,
            'sale_id' => $sale->id,
            'type' => 'earn',
            'points' => 19,
            'balance_after' => 119,
        ]);
    }

    public function test_checkout_tukar_poin_mengurangi_saldo_dan_total(): void
    {
        $response = $this->actingAs($this->kasir)->post('/kasir', $this->cartPayload([
            'items' => [
                ['product_id' => $this->kopi->id, 'qty' => 1, 'discount' => 0],
            ],
            'points_redeemed' => 50,
            'payments' => [
                ['method' => 'tunai', 'amount' => 105450],
            ],
        ]));

        $sale = Sale::first();
        $this->assertNotNull($sale);
        $response->assertRedirect(route('penjualan.struk', $sale));

        $this->assertSame(50, $sale->points_redeemed);
        $this->assertSame(105450.0, (float) $sale->grand_total);
        $this->assertSame(10, $sale->points_earned);
        $this->assertSame(60, $this->member->fresh()->points);
        $this->assertDatabaseHas('point_transactions', [
            'customer_id' => $this->member->id,
            'sale_id' => $sale->id,
            'type' => 'redeem',
            'points' => -50,
            'balance_after' => 50,
        ]);
        $this->assertDatabaseHas('point_transactions', [
            'customer_id' => $this->member->id,
            'sale_id' => $sale->id,
            'type' => 'earn',
            'points' => 10,
            'balance_after' => 60,
        ]);
    }

    public function test_tukar_poin_dibatasi_nilai_belanja(): void
    {
        $murah = Product::factory()->create(['selling_price' => 5000, 'stock' => 10]);

        $this->actingAs($this->kasir)->post('/kasir', $this->cartPayload([
            'items' => [
                ['product_id' => $murah->id, 'qty' => 1, 'discount' => 0],
            ],
            'points_redeemed' => 100,
            'payments' => [
                ['method' => 'tunai', 'amount' => 1000],
            ],
        ]));

        $sale = Sale::first();
        $this->assertNotNull($sale);
        // Belanja Rp5.000 hanya bisa menyerap 50 poin (Rp5.000),
        // sisanya tidak ikut terpakai.
        $this->assertSame(50, $sale->points_redeemed);
        $this->assertSame(0.0, (float) $sale->grand_total);
        $this->assertSame(50, $this->member->fresh()->points);
    }

    public function test_tukar_poin_melebihi_saldo_ditolak(): void
    {
        $response = $this->actingAs($this->kasir)->post('/kasir', $this->cartPayload([
            'points_redeemed' => 101,
        ]));

        $response->assertSessionHasErrors('points_redeemed');
        $this->assertSame(0, Sale::count());
        $this->assertSame(100, $this->member->fresh()->points);
    }

    public function test_bukan_member_tukar_poin_ditolak(): void
    {
        $biasa = Customer::factory()->create(['is_member' => false, 'points' => 50]);

        $response = $this->actingAs($this->kasir)->post('/kasir', $this->cartPayload([
            'customer_id' => $biasa->id,
            'points_redeemed' => 10,
        ]));

        $response->assertSessionHasErrors('points_redeemed');
        $this->assertSame(0, Sale::count());
    }

    public function test_bukan_member_tidak_dapat_poin(): void
    {
        $biasa = Customer::factory()->create(['is_member' => false]);

        $this->actingAs($this->kasir)->post('/kasir', $this->cartPayload([
            'customer_id' => $biasa->id,
            'promo_code' => 'HEMAT10',
        ]));

        $sale = Sale::first();
        $this->assertNotNull($sale);
        $this->assertSame(0, $sale->points_earned);
        $this->assertSame(0, $biasa->fresh()->points);
        $this->assertDatabaseMissing('point_transactions', ['sale_id' => $sale->id]);
    }

    public function test_tukar_poin_negatif_ditolak_validasi(): void
    {
        $response = $this->actingAs($this->kasir)->post('/kasir', $this->cartPayload([
            'points_redeemed' => -5,
        ]));

        $response->assertSessionHasErrors('points_redeemed');
        $this->assertSame(0, Sale::count());
    }

    public function test_checkout_promo_kedaluwarsa_ditolak(): void
    {
        Promo::create([
            'code' => 'LAMA',
            'name' => 'Promo lama',
            'type' => 'persen',
            'value' => 10,
            'min_purchase' => 0,
            'ends_at' => now()->subDay(),
            'is_active' => true,
        ]);

        $response = $this->actingAs($this->kasir)->post('/kasir', $this->cartPayload([
            'promo_code' => 'LAMA',
        ]));

        $response->assertSessionHasErrors('promo_code');
        $this->assertSame(0, Sale::count());
    }

    public function test_checkout_promo_kuota_habis_ditolak(): void
    {
        Promo::create([
            'code' => 'HABIS',
            'name' => 'Kuota habis',
            'type' => 'persen',
            'value' => 10,
            'min_purchase' => 0,
            'usage_limit' => 1,
            'used_count' => 1,
            'is_active' => true,
        ]);

        $response = $this->actingAs($this->kasir)->post('/kasir', $this->cartPayload([
            'promo_code' => 'HABIS',
        ]));

        $response->assertSessionHasErrors('promo_code');
        $this->assertSame(0, Sale::count());
    }

    public function test_void_membalikkan_poin_dan_pemakaian_promo(): void
    {
        $this->actingAs($this->kasir)->post('/kasir', $this->cartPayload([
            'promo_code' => 'HEMAT10',
            'points_redeemed' => 50,
        ]));

        $sale = Sale::first();
        $this->assertSame(69, $this->member->fresh()->points);
        $this->assertSame(1, Promo::where('code', 'HEMAT10')->first()->used_count);

        $response = $this->actingAs($this->owner)->post('/penjualan/'.$sale->id.'/batal', [
            'void_reason' => 'Pelanggan batal.',
        ]);

        $response->assertRedirect(route('penjualan.show', $sale));
        $this->assertSame('voided', $sale->fresh()->status);
        $this->assertSame(100, $this->member->fresh()->points);
        $this->assertSame(0, Promo::where('code', 'HEMAT10')->first()->used_count);
        $this->assertDatabaseHas('point_transactions', [
            'customer_id' => $this->member->id,
            'sale_id' => $sale->id,
            'type' => 'earn',
            'points' => -19,
        ]);
        $this->assertDatabaseHas('point_transactions', [
            'customer_id' => $this->member->id,
            'sale_id' => $sale->id,
            'type' => 'redeem',
            'points' => 50,
            'balance_after' => 100,
        ]);
    }

    public function test_halaman_riwayat_poin_menampilkan_transaksi(): void
    {
        $this->actingAs($this->kasir)->post('/kasir', $this->cartPayload([
            'promo_code' => 'HEMAT10',
        ]));

        $response = $this->actingAs($this->kasir)->get('/pelanggan/'.$this->member->id.'/riwayat-poin');

        $response->assertOk();
        $response->assertInertia(fn ($page) => $page
            ->component('MasterData/Customer/PointHistory')
            ->has('history.data', 1));
    }
}
