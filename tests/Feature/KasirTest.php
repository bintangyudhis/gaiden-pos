<?php

namespace Tests\Feature;

use App\Models\Outlet;
use App\Models\Product;
use App\Models\Sale;
use App\Models\User;
use App\Services\ShiftService;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class KasirTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private User $kasir;

    private Outlet $outlet;

    private Product $kopi;

    private Product $teh;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
        $this->owner = User::factory()->create();
        $this->owner->assignRole('owner');
        $this->kasir = User::factory()->create();
        $this->kasir->assignRole('kasir');
        $this->outlet = Outlet::factory()->create();
        $this->kopi = Product::factory()->create(['selling_price' => 12000, 'stock' => 10]);
        $this->teh = Product::factory()->create(['selling_price' => 7000, 'stock' => 5]);
        app(ShiftService::class)->openShift($this->kasir->id, $this->outlet->id, 100000);
    }

    private function cartPayload(array $overrides = []): array
    {
        return array_merge([
            'outlet_id' => $this->outlet->id,
            'items' => [
                ['product_id' => $this->kopi->id, 'qty' => 2, 'discount' => 0],
                ['product_id' => $this->teh->id, 'qty' => 1, 'discount' => 0],
            ],
            'global_discount_percent' => 0,
            'tax_mode' => 'exclusive',
            'tax_enabled' => true,
            'payments' => [
                ['method' => 'tunai', 'amount' => 50000],
            ],
        ], $overrides);
    }

    public function test_kasir_bisa_buka_halaman_kasir(): void
    {
        $response = $this->actingAs($this->kasir)->get('/kasir');

        $response->assertOk();
        $response->assertInertia(fn ($page) => $page
            ->component('Kasir/Index')
            ->has('products')
            ->has('outlets')
            ->has('heldSales'));
    }

    public function test_user_tanpa_izin_kasir_ditolak(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get('/kasir')->assertForbidden();
        $this->actingAs($user)->post('/kasir', $this->cartPayload())->assertForbidden();
    }

    public function test_checkout_tunai_sukses_dan_stok_berkurang(): void
    {
        $response = $this->actingAs($this->kasir)->post('/kasir', $this->cartPayload());

        $sale = Sale::first();
        $this->assertNotNull($sale);
        $response->assertRedirect(route('penjualan.struk', $sale));

        $this->assertSame('completed', $sale->status);
        $this->assertSame(31000.0, (float) $sale->subtotal);
        $this->assertSame(3410.0, (float) $sale->tax_total);
        $this->assertSame(34410.0, (float) $sale->grand_total);
        $this->assertSame(50000.0, (float) $sale->paid_total);
        $this->assertSame(15590.0, (float) $sale->change_total);
        $this->assertSame(8, $this->kopi->fresh()->stock);
        $this->assertSame(4, $this->teh->fresh()->stock);
        $this->assertDatabaseHas('sale_items', ['sale_id' => $sale->id, 'product_id' => $this->kopi->id, 'qty' => 2]);
        $this->assertDatabaseHas('payments', ['sale_id' => $sale->id, 'method' => 'tunai', 'amount' => 50000]);
        $this->assertMatchesRegularExpression('/^INV-.*-\d{8}-\d{4}$/', $sale->invoice_number);
    }

    public function test_checkout_gagal_bila_stok_kurang(): void
    {
        $response = $this->actingAs($this->kasir)->post('/kasir', $this->cartPayload([
            'items' => [
                ['product_id' => $this->kopi->id, 'qty' => 99, 'discount' => 0],
            ],
        ]));

        $response->assertSessionHasErrors('items');
        $this->assertSame(0, Sale::count());
        $this->assertSame(10, $this->kopi->fresh()->stock);
    }

    public function test_checkout_gagal_bila_pembayaran_kurang(): void
    {
        $response = $this->actingAs($this->kasir)->post('/kasir', $this->cartPayload([
            'payments' => [
                ['method' => 'tunai', 'amount' => 10000],
            ],
        ]));

        $response->assertSessionHasErrors('payments');
        $this->assertSame(0, Sale::count());
    }

    public function test_pembayaran_non_tunai_harus_pas(): void
    {
        $response = $this->actingAs($this->kasir)->post('/kasir', $this->cartPayload([
            'payments' => [
                ['method' => 'transfer', 'amount' => 50000],
            ],
        ]));

        $response->assertSessionHasErrors('payments');
        $this->assertSame(0, Sale::count());
    }

    public function test_pembayaran_qris_pas_diterima(): void
    {
        $response = $this->actingAs($this->kasir)->post('/kasir', $this->cartPayload([
            'payments' => [
                ['method' => 'qris', 'amount' => 34410, 'reference' => 'QR-123'],
            ],
        ]));

        $response->assertRedirect();
        $this->assertSame(1, Sale::completed()->count());
    }

    public function test_tahan_lalu_selesaikan_transaksi(): void
    {
        $payload = $this->cartPayload();
        unset($payload['payments']);

        $holdResponse = $this->actingAs($this->kasir)->post('/kasir/tahan', $payload);
        $holdResponse->assertRedirect(route('kasir.index'));

        $sale = Sale::first();
        $this->assertSame('held', $sale->status);
        $this->assertSame(10, $this->kopi->fresh()->stock);

        $completeResponse = $this->actingAs($this->kasir)->post('/kasir/'.$sale->id.'/selesaikan', [
            'payments' => [
                ['method' => 'tunai', 'amount' => 40000],
            ],
        ]);

        $completeResponse->assertRedirect(route('penjualan.struk', $sale));
        $this->assertSame('completed', $sale->fresh()->status);
        $this->assertSame(8, $this->kopi->fresh()->stock);
    }

    public function test_batalkan_transaksi_mengembalikan_stok(): void
    {
        $this->actingAs($this->kasir)->post('/kasir', $this->cartPayload());
        $sale = Sale::first();

        $response = $this->actingAs($this->owner)->post('/penjualan/'.$sale->id.'/batal', [
            'void_reason' => 'Pelanggan salah bayar',
        ]);

        $response->assertRedirect(route('penjualan.show', $sale));
        $this->assertSame('voided', $sale->fresh()->status);
        $this->assertSame(10, $this->kopi->fresh()->stock);
        $this->assertSame(5, $this->teh->fresh()->stock);
    }

    public function test_kasir_tidak_bisa_batalkan_transaksi(): void
    {
        $this->actingAs($this->kasir)->post('/kasir', $this->cartPayload());
        $sale = Sale::first();

        $this->actingAs($this->kasir)
            ->post('/penjualan/'.$sale->id.'/batal', ['void_reason' => 'Coba'])
            ->assertForbidden();
    }

    public function test_riwayat_penjualan_menampilkan_transaksi(): void
    {
        $this->actingAs($this->kasir)->post('/kasir', $this->cartPayload());

        $response = $this->actingAs($this->owner)->get('/penjualan');

        $response->assertOk();
        $response->assertInertia(fn ($page) => $page
            ->component('Penjualan/Index')
            ->has('sales.data', 1)
            ->has('summary'));
    }

    public function test_api_checkout_lewat_sanctum(): void
    {
        $token = $this->kasir->createToken('kasir-test')->plainTextToken;

        $response = $this->withHeader('Authorization', 'Bearer '.$token)
            ->postJson('/api/v1/sales', $this->cartPayload());

        $response->assertCreated();
        $response->assertJsonPath('status', 'completed');
        $response->assertJsonPath('grand_total', '34410.00');
        $this->assertSame(1, Sale::count());
    }
}
