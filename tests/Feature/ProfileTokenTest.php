<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProfileTokenTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
        $this->owner = User::factory()->create();
        $this->owner->assignRole('owner');
    }

    public function test_halaman_profil_memuat_daftar_token(): void
    {
        $this->owner->createToken('satu');

        $response = $this->actingAs($this->owner)->get(route('profile.edit'));

        $response->assertOk();
        $response->assertInertia(fn ($page) => $page
            ->has('tokens', 1)
            ->where('tokens.0.name', 'satu')
        );
    }

    public function test_buat_token_dari_profil(): void
    {
        $response = $this->actingAs($this->owner)
            ->post(route('profile.tokens.store'), ['name' => 'web-test', 'expires_in_days' => 30]);

        $response->assertRedirect(route('profile.edit'));
        $response->assertSessionHas('plain_token');
        $this->assertSame(1, $this->owner->tokens()->count());
        $this->assertNotNull($this->owner->tokens()->first()->expires_at);
    }

    public function test_buat_token_tanpa_nama_ditolak(): void
    {
        $this->actingAs($this->owner)
            ->post(route('profile.tokens.store'), ['expires_in_days' => 30])
            ->assertSessionHasErrors('name');
    }

    public function test_cabut_token_dari_profil(): void
    {
        $token = $this->owner->createToken('dicabut');

        $this->actingAs($this->owner)
            ->delete(route('profile.tokens.destroy', $token->accessToken->id))
            ->assertRedirect(route('profile.edit'));

        $this->assertSame(0, $this->owner->tokens()->count());
    }

    public function test_cabut_token_orang_lain_dari_profil_ditolak(): void
    {
        $token = $this->owner->createToken('milik-owner');
        $kasir = User::factory()->create();
        $kasir->assignRole('kasir');

        $this->actingAs($kasir)
            ->delete(route('profile.tokens.destroy', $token->accessToken->id))
            ->assertNotFound();

        $this->assertSame(1, $this->owner->tokens()->count());
    }
}
