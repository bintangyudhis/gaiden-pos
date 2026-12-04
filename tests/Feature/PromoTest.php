<?php

namespace Tests\Feature;

use App\Models\Promo;
use App\Models\Sale;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PromoTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private User $admin;

    private User $kasir;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
        $this->owner = User::factory()->create();
        $this->owner->assignRole('owner');
        $this->admin = User::factory()->create();
        $this->admin->assignRole('admin');
        $this->kasir = User::factory()->create();
        $this->kasir->assignRole('kasir');
    }

    private function promoPayload(array $overrides = []): array
    {
        return array_merge([
            'code' => 'HEMAT10',
            'name' => 'Hemat 10%',
            'type' => 'persen',
            'value' => 10,
            'min_purchase' => 100000,
            'max_discount' => 50000,
            'is_active' => true,
            'is_member_only' => false,
        ], $overrides);
    }

    public function test_owner_bisa_buka_halaman_promo(): void
    {
        $response = $this->actingAs($this->owner)->get('/promo');

        $response->assertOk();
        $response->assertInertia(fn ($page) => $page
            ->component('MasterData/Promo/Index')
            ->has('promos'));
    }

    public function test_kasir_tidak_bisa_buka_halaman_promo(): void
    {
        $this->actingAs($this->kasir)->get('/promo')->assertForbidden();
        $this->actingAs($this->kasir)->post('/promo', $this->promoPayload())->assertForbidden();
    }

    public function test_admin_bisa_buat_promo(): void
    {
        $response = $this->actingAs($this->admin)->post('/promo', $this->promoPayload());

        $response->assertRedirect(route('promo.index'));
        $this->assertDatabaseHas('promos', ['code' => 'HEMAT10', 'type' => 'persen', 'value' => 10]);
    }

    public function test_kode_promo_disimpan_huruf_besar(): void
    {
        $this->actingAs($this->admin)->post('/promo', $this->promoPayload(['code' => 'hemat10']));

        $this->assertDatabaseHas('promos', ['code' => 'HEMAT10']);
    }

    public function test_kode_promo_duplikat_ditolak(): void
    {
        Promo::create($this->promoPayload());

        $response = $this->actingAs($this->admin)->post('/promo', $this->promoPayload());

        $response->assertSessionHasErrors('code');
        $this->assertSame(1, Promo::count());
    }

    public function test_promo_persen_lebih_dari_seratus_ditolak(): void
    {
        $response = $this->actingAs($this->admin)->post('/promo', $this->promoPayload(['value' => 150]));

        $response->assertSessionHasErrors('value');
        $this->assertSame(0, Promo::count());
    }

    public function test_admin_bisa_ubah_dan_nonaktifkan_promo(): void
    {
        $promo = Promo::create($this->promoPayload());

        $response = $this->actingAs($this->admin)->put('/promo/'.$promo->id, $this->promoPayload([
            'name' => 'Hemat 10% Baru',
            'is_active' => false,
        ]));

        $response->assertRedirect(route('promo.index'));
        $this->assertDatabaseHas('promos', ['id' => $promo->id, 'name' => 'Hemat 10% Baru', 'is_active' => false]);
    }

    public function test_admin_bisa_hapus_promo_belum_terpakai(): void
    {
        $promo = Promo::create($this->promoPayload());

        $response = $this->actingAs($this->admin)->delete('/promo/'.$promo->id);

        $response->assertRedirect(route('promo.index'));
        $this->assertDatabaseMissing('promos', ['id' => $promo->id]);
    }

    public function test_promo_yang_sudah_terpakai_tidak_bisa_dihapus(): void
    {
        $promo = Promo::create($this->promoPayload());
        Sale::factory()->create(['promo_id' => $promo->id]);

        $response = $this->actingAs($this->admin)->delete('/promo/'.$promo->id);

        $response->assertRedirect(route('promo.index'));
        $response->assertSessionHas('error');
        $this->assertDatabaseHas('promos', ['id' => $promo->id]);
    }

    public function test_cek_promo_mengembalikan_nominal_diskon(): void
    {
        Promo::create($this->promoPayload());

        $response = $this->actingAs($this->kasir)->postJson('/kasir/cek-promo', [
            'code' => 'HEMAT10',
            'subtotal' => 200000,
        ]);

        $response->assertOk();
        $response->assertJsonPath('data.code', 'HEMAT10');
        $response->assertJsonPath('data.discount', 20000);
    }

    public function test_cek_promo_kedaluwarsa_mengembalikan_422(): void
    {
        Promo::create($this->promoPayload(['ends_at' => now()->subDay()]));

        $response = $this->actingAs($this->kasir)->postJson('/kasir/cek-promo', [
            'code' => 'HEMAT10',
            'subtotal' => 200000,
        ]);

        $response->assertStatus(422);
        $response->assertJsonPath('message', 'Kode promo HEMAT10 sudah kedaluwarsa.');
    }

    public function test_cek_promo_member_ditolak_untuk_bukan_member(): void
    {
        Promo::create($this->promoPayload(['is_member_only' => true, 'min_purchase' => 0]));
        $customer = \App\Models\Customer::factory()->create(['is_member' => false]);

        $response = $this->actingAs($this->kasir)->postJson('/kasir/cek-promo', [
            'code' => 'HEMAT10',
            'subtotal' => 200000,
            'customer_id' => $customer->id,
        ]);

        $response->assertStatus(422);
    }

    public function test_daftar_promo_bisa_dicari_berdasarkan_kode(): void
    {
        Promo::create($this->promoPayload());
        Promo::create($this->promoPayload(['code' => 'GAIDEN5K', 'name' => 'Potongan Rp5.000', 'type' => 'nominal', 'value' => 5000, 'min_purchase' => 50000, 'max_discount' => null]));

        $response = $this->actingAs($this->owner)->get('/promo?search=GAIDEN');

        $response->assertOk();
        $response->assertInertia(fn ($page) => $page
            ->component('MasterData/Promo/Index')
            ->has('promos.data', 1));
    }

    public function test_tanggal_selesai_sebelum_mulai_ditolak(): void
    {
        $response = $this->actingAs($this->admin)->post('/promo', $this->promoPayload([
            'starts_at' => now()->addDays(5)->format('Y-m-d H:i:s'),
            'ends_at' => now()->format('Y-m-d H:i:s'),
        ]));

        $response->assertSessionHasErrors('ends_at');
        $this->assertSame(0, Promo::count());
    }
}
