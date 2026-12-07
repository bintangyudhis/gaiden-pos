<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SecurityHeadersTest extends TestCase
{
    use RefreshDatabase;

    public function test_halaman_web_memiliki_header_keamanan(): void
    {
        $response = $this->get('/login');

        $response->assertOk();
        $response->assertHeader('X-Content-Type-Options', 'nosniff');
        $response->assertHeader('X-Frame-Options', 'SAMEORIGIN');
        $response->assertHeader('Referrer-Policy', 'no-referrer-when-downgrade');
        $response->assertHeader('Permissions-Policy', 'camera=(), microphone=(), geolocation=()');
    }

    public function test_api_memiliki_header_keamanan_dan_tanpa_token_401(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $owner = User::factory()->create();
        $owner->assignRole('owner');
        $token = $owner->createToken('tes')->plainTextToken;

        $anon = $this->getJson('/api/v1/products');
        $anon->assertUnauthorized();
        $anon->assertHeader('X-Content-Type-Options', 'nosniff');

        $authed = $this->withHeader('Authorization', 'Bearer '.$token)
            ->getJson('/api/v1/products');
        $authed->assertOk();
        $authed->assertHeader('X-Frame-Options', 'SAMEORIGIN');
    }
}
