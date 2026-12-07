<?php

namespace Tests\Feature;

use App\Models\Outlet;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ApiTokenTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private User $kasir;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
        $this->owner = User::factory()->create();
        $this->owner->assignRole('owner');
        $this->kasir = User::factory()->create();
        $this->kasir->assignRole('kasir');
    }

    public function test_token_tanpa_login_ditolak_401(): void
    {
        $this->getJson('/api/v1/me')->assertUnauthorized();
        $this->getJson('/api/v1/tokens')->assertUnauthorized();
    }

    public function test_buat_token_mengembalikan_token_mentah_sekali(): void
    {
        $response = $this->actingAs($this->owner)
            ->postJson('/api/v1/tokens', ['name' => 'integrasi-toko', 'expires_in_days' => 30]);

        $response->assertCreated();
        $response->assertJsonPath('name', 'integrasi-toko');
        $this->assertNotEmpty($response->json('token'));
        $this->assertNotNull($response->json('expires_at'));
        $this->assertSame(1, $this->owner->tokens()->count());
    }

    public function test_buat_token_tanpa_nama_ditolak(): void
    {
        $this->actingAs($this->owner)
            ->postJson('/api/v1/tokens', ['expires_in_days' => 30])
            ->assertUnprocessable();
    }

    public function test_token_baru_bisa_memanggil_api(): void
    {
        $plain = $this->actingAs($this->owner)
            ->postJson('/api/v1/tokens', ['name' => 'tes'])
            ->json('token');

        $this->withHeader('Authorization', 'Bearer '.$plain)
            ->getJson('/api/v1/me')
            ->assertOk()
            ->assertJsonPath('email', $this->owner->email)
            ->assertJsonPath('roles.0', 'owner');
    }

    public function test_daftar_token_tidak_memuat_token_mentah(): void
    {
        $this->owner->createToken('satu');

        $response = $this->actingAs($this->owner)->getJson('/api/v1/tokens');

        $response->assertOk();
        $this->assertCount(1, $response->json());
        $this->assertArrayNotHasKey('token', $response->json()[0]);
        $this->assertSame('satu', $response->json()[0]['name']);
    }

    public function test_cabut_token_milik_sendiri(): void
    {
        $token = $this->owner->createToken('dicabut');

        $this->withHeader('Authorization', 'Bearer '.$token->plainTextToken)
            ->deleteJson('/api/v1/tokens/'.$token->accessToken->id)
            ->assertOk();

        $this->assertSame(0, $this->owner->tokens()->count());
        // Guard menyimpan pengguna yang sudah diautentikasi di dalam
        // satu tes, jadi lupakan guard sebelum memeriksa token yang dicabut.
        $this->app['auth']->forgetGuards();
        $this->withHeader('Authorization', 'Bearer '.$token->plainTextToken)
            ->getJson('/api/v1/me')
            ->assertUnauthorized();
    }

    public function test_cabut_token_orang_lain_ditolak_404(): void
    {
        $token = $this->owner->createToken('milik-owner');

        $this->actingAs($this->kasir)
            ->deleteJson('/api/v1/tokens/'.$token->accessToken->id)
            ->assertNotFound();

        $this->assertSame(1, $this->owner->tokens()->count());
    }

    public function test_token_kedaluwarsa_ditolak_401(): void
    {
        $token = $this->owner->createToken('kedaluwarsa', ['*'], now()->subDay());

        $this->withHeader('Authorization', 'Bearer '.$token->plainTextToken)
            ->getJson('/api/v1/me')
            ->assertUnauthorized();
    }

    public function test_me_memuat_peran_dan_outlet_asal(): void
    {
        $outlet = Outlet::factory()->create();
        $this->kasir->update(['outlet_id' => $outlet->id]);

        $this->actingAs($this->kasir)
            ->getJson('/api/v1/me')
            ->assertOk()
            ->assertJsonPath('roles.0', 'kasir')
            ->assertJsonPath('outlet_id', $outlet->id)
            ->assertJsonPath('outlet.name', $outlet->name);
    }

    public function test_outlets_kasir_hanya_melihat_outlet_asal(): void
    {
        $pusat = Outlet::factory()->create(['name' => 'Pusat']);
        Outlet::factory()->create(['name' => 'Cabang']);
        $this->kasir->update(['outlet_id' => $pusat->id]);

        $response = $this->actingAs($this->kasir)->getJson('/api/v1/outlets');

        $response->assertOk();
        $this->assertCount(1, $response->json());
        $this->assertSame('Pusat', $response->json()[0]['name']);
    }

    public function test_outlets_owner_melihat_semua_outlet_aktif(): void
    {
        Outlet::factory()->create();
        Outlet::factory()->create(['is_active' => false]);
        Outlet::factory()->create();

        $response = $this->actingAs($this->owner)->getJson('/api/v1/outlets');

        $response->assertOk();
        $this->assertCount(2, $response->json());
    }
}
