<?php

namespace Tests\Feature;

use App\Models\Outlet;
use App\Models\Product;
use App\Models\Sale;
use App\Models\Shift;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ApiSaleAccessTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private User $kasir;

    private Outlet $pusat;

    private Outlet $cabang;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
        $this->owner = User::factory()->create();
        $this->owner->assignRole('owner');
        $this->kasir = User::factory()->create();
        $this->kasir->assignRole('kasir');
        $this->pusat = Outlet::factory()->create(['code' => 'PST']);
        $this->cabang = Outlet::factory()->create(['code' => 'CBG']);
        $this->kasir->update(['outlet_id' => $this->pusat->id]);
    }

    private function bukaShift(User $user, Outlet $outlet): void
    {
        Shift::create([
            'user_id' => $user->id,
            'outlet_id' => $outlet->id,
            'opened_at' => now(),
            'opening_cash' => 100000,
            'status' => Shift::STATUS_OPEN,
        ]);
    }

    /**
     * Guard menyimpan pengguna yang sudah diautentikasi selama satu tes,
     * jadi lupakan guard sebelum tiap request dengan token pengguna lain.
     */
    private function asBearerToken(User $user): static
    {
        $this->app['auth']->forgetGuards();
        $token = $user->createToken('tes')->plainTextToken;

        return $this->withHeader('Authorization', 'Bearer '.$token);
    }

    private function buatPenjualan(User $user, Outlet $outlet): Sale
    {
        $product = Product::factory()->create(['selling_price' => 50000, 'stock' => 10]);

        $response = $this->asBearerToken($user)
            ->postJson('/api/v1/sales', [
                'outlet_id' => $outlet->id,
                'items' => [['product_id' => $product->id, 'qty' => 1]],
                'payments' => [['method' => 'tunai', 'amount' => 55500]],
            ]);

        $response->assertCreated();

        return Sale::findOrFail($response->json('id'));
    }

    public function test_kasir_checkout_di_outlet_lain_ditolak(): void
    {
        $this->bukaShift($this->kasir, $this->cabang);
        $product = Product::factory()->create(['selling_price' => 10000, 'stock' => 5]);
        $this->asBearerToken($this->kasir)
            ->postJson('/api/v1/sales', [
                'outlet_id' => $this->cabang->id,
                'items' => [['product_id' => $product->id, 'qty' => 1]],
                'payments' => [['method' => 'tunai', 'amount' => 11100]],
            ])
            ->assertUnprocessable();
    }

    public function test_kasir_tanpa_shift_terbuka_ditolak(): void
    {
        $product = Product::factory()->create(['selling_price' => 10000, 'stock' => 5]);
        $this->asBearerToken($this->kasir)
            ->postJson('/api/v1/sales', [
                'outlet_id' => $this->pusat->id,
                'items' => [['product_id' => $product->id, 'qty' => 1]],
                'payments' => [['method' => 'tunai', 'amount' => 11100]],
            ])
            ->assertUnprocessable();
    }

    public function test_kasir_hanya_melihat_penjualan_outlet_asal(): void
    {
        $this->bukaShift($this->kasir, $this->pusat);
        $this->buatPenjualan($this->kasir, $this->pusat);
        $this->buatPenjualan($this->owner, $this->cabang);

        $response = $this->asBearerToken($this->kasir)
            ->getJson('/api/v1/sales');

        $response->assertOk();
        $this->assertSame(1, $response->json('total'));
        $this->assertSame($this->pusat->id, $response->json('data')[0]['outlet_id']);
    }

    public function test_kasir_buka_detail_penjualan_outlet_lain_ditolak_404(): void
    {
        $saleCabang = $this->buatPenjualan($this->owner, $this->cabang);

        $this->asBearerToken($this->kasir)
            ->getJson('/api/v1/sales/'.$saleCabang->id)
            ->assertNotFound();
    }

    public function test_void_lewat_api_mengembalikan_stok(): void
    {
        $sale = $this->buatPenjualan($this->owner, $this->pusat);
        $product = $sale->items()->first()->product;
        $this->assertSame(9, $product->fresh()->stock);

        $response = $this->asBearerToken($this->owner)
            ->postJson('/api/v1/sales/'.$sale->id.'/void', ['void_reason' => 'Salah input']);

        $response->assertOk();
        $response->assertJsonPath('status', 'voided');
        $this->assertSame(10, $product->fresh()->stock);
    }

    public function test_void_tanpa_alasan_ditolak(): void
    {
        $sale = $this->buatPenjualan($this->owner, $this->pusat);

        $this->asBearerToken($this->owner)
            ->postJson('/api/v1/sales/'.$sale->id.'/void', [])
            ->assertUnprocessable();
    }

    public function test_kasir_tidak_bisa_void_lewat_api(): void
    {
        $sale = $this->buatPenjualan($this->owner, $this->pusat);

        $this->asBearerToken($this->kasir)
            ->postJson('/api/v1/sales/'.$sale->id.'/void', ['void_reason' => 'Coba'])
            ->assertForbidden();
    }

    public function test_void_dua_kali_ditolak(): void
    {
        $sale = $this->buatPenjualan($this->owner, $this->pusat);
        $plain = $this->owner->createToken('tes')->plainTextToken;

        $this->withHeader('Authorization', 'Bearer '.$plain)
            ->postJson('/api/v1/sales/'.$sale->id.'/void', ['void_reason' => 'Pertama'])
            ->assertOk();
        $this->app['auth']->forgetGuards();
        $this->withHeader('Authorization', 'Bearer '.$plain)
            ->postJson('/api/v1/sales/'.$sale->id.'/void', ['void_reason' => 'Kedua'])
            ->assertUnprocessable();
    }
}
