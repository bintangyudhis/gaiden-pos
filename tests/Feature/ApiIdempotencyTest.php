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

class ApiIdempotencyTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private Outlet $outlet;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
        $this->owner = User::factory()->create();
        $this->owner->assignRole('owner');
        $this->outlet = Outlet::factory()->create();
    }

    private function payload(Product $product, int $amount = 55500): array
    {
        return [
            'outlet_id' => $this->outlet->id,
            'items' => [['product_id' => $product->id, 'qty' => 1]],
            'payments' => [['method' => 'tunai', 'amount' => $amount]],
        ];
    }

    public function test_kirim_ulang_kunci_sama_hanya_satu_transaksi(): void
    {
        $product = Product::factory()->create(['selling_price' => 50000, 'stock' => 10]);
        $token = $this->owner->createToken('tes')->plainTextToken;

        $first = $this->withHeader('Authorization', 'Bearer '.$token)
            ->withHeader('Idempotency-Key', 'offline-abc-123')
            ->postJson('/api/v1/sales', $this->payload($product));
        $first->assertCreated();

        $second = $this->withHeader('Authorization', 'Bearer '.$token)
            ->withHeader('Idempotency-Key', 'offline-abc-123')
            ->postJson('/api/v1/sales', $this->payload($product));
        $second->assertCreated();
        $this->assertSame($first->json('id'), $second->json('id'));
        $this->assertSame($first->json('invoice_number'), $second->json('invoice_number'));

        $this->assertSame(1, Sale::count());
        $this->assertSame(9, $product->fresh()->stock);
    }

    public function test_kunci_beda_membuat_transaksi_beda(): void
    {
        $product = Product::factory()->create(['selling_price' => 50000, 'stock' => 10]);
        $token = $this->owner->createToken('tes')->plainTextToken;

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->withHeader('Idempotency-Key', 'kunci-1')
            ->postJson('/api/v1/sales', $this->payload($product))
            ->assertCreated();
        $this->app['auth']->forgetGuards();
        $this->withHeader('Authorization', 'Bearer '.$token)
            ->withHeader('Idempotency-Key', 'kunci-2')
            ->postJson('/api/v1/sales', $this->payload($product))
            ->assertCreated();

        $this->assertSame(2, Sale::count());
    }

    public function test_kunci_sama_milik_pengguna_lain_tidak_bentrok(): void
    {
        $product = Product::factory()->create(['selling_price' => 50000, 'stock' => 10]);
        $ownerDua = User::factory()->create();
        $ownerDua->assignRole('owner');
        $tokenOwner = $this->owner->createToken('tes')->plainTextToken;
        $tokenDua = $ownerDua->createToken('tes')->plainTextToken;

        $this->withHeader('Authorization', 'Bearer '.$tokenOwner)
            ->withHeader('Idempotency-Key', 'kunci-sama')
            ->postJson('/api/v1/sales', $this->payload($product))
            ->assertCreated();
        $this->app['auth']->forgetGuards();
        $this->withHeader('Authorization', 'Bearer '.$tokenDua)
            ->withHeader('Idempotency-Key', 'kunci-sama')
            ->postJson('/api/v1/sales', $this->payload($product))
            ->assertCreated();

        $this->assertSame(2, Sale::count());
    }

    public function test_checkout_gagal_tidak_mengunci_kunci(): void
    {
        $product = Product::factory()->create(['selling_price' => 50000, 'stock' => 1]);
        $token = $this->owner->createToken('tes')->plainTextToken;

        // Stok hanya 1, qty 2 gagal; kunci boleh dipakai lagi.
        $this->withHeader('Authorization', 'Bearer '.$token)
            ->withHeader('Idempotency-Key', 'kunci-gagal')
            ->postJson('/api/v1/sales', [
                'outlet_id' => $this->outlet->id,
                'items' => [['product_id' => $product->id, 'qty' => 2]],
                'payments' => [['method' => 'tunai', 'amount' => 111000]],
            ])
            ->assertUnprocessable();

        $this->app['auth']->forgetGuards();
        $this->withHeader('Authorization', 'Bearer '.$token)
            ->withHeader('Idempotency-Key', 'kunci-gagal')
            ->postJson('/api/v1/sales', $this->payload($product))
            ->assertCreated();

        $this->assertSame(1, Sale::count());
    }

    public function test_tanpa_kunci_tetap_jalan_normal(): void
    {
        $product = Product::factory()->create(['selling_price' => 50000, 'stock' => 10]);
        $token = $this->owner->createToken('tes')->plainTextToken;

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->postJson('/api/v1/sales', $this->payload($product))
            ->assertCreated();
        $this->app['auth']->forgetGuards();
        $this->withHeader('Authorization', 'Bearer '.$token)
            ->postJson('/api/v1/sales', $this->payload($product))
            ->assertCreated();

        $this->assertSame(2, Sale::count());
    }

    public function test_kasir_web_kirim_ulang_kunci_sama_hanya_satu_transaksi(): void
    {
        $kasir = User::factory()->create();
        $kasir->assignRole('kasir');
        $kasir->update(['outlet_id' => $this->outlet->id]);
        Shift::create([
            'user_id' => $kasir->id,
            'outlet_id' => $this->outlet->id,
            'opened_at' => now(),
            'opening_cash' => 100000,
            'status' => Shift::STATUS_OPEN,
        ]);
        $product = Product::factory()->create(['selling_price' => 50000, 'stock' => 10]);

        $payload = [
            'outlet_id' => $this->outlet->id,
            'items' => [['product_id' => $product->id, 'qty' => 1]],
            'payments' => [['method' => 'tunai', 'amount' => 55500]],
        ];

        $first = $this->actingAs($kasir)
            ->withHeader('Idempotency-Key', 'web-abc-123')
            ->post(route('kasir.store'), $payload);
        $first->assertRedirect();

        $second = $this->actingAs($kasir)
            ->withHeader('Idempotency-Key', 'web-abc-123')
            ->post(route('kasir.store'), $payload);
        $second->assertRedirect();

        $this->assertSame($first->getTargetUrl(), $second->getTargetUrl());
        $this->assertSame(1, Sale::count());
        $this->assertSame(9, $product->fresh()->stock);
    }

    public function test_kasir_web_sinkronisasi_offline_mengembalikan_json(): void
    {
        $kasir = User::factory()->create();
        $kasir->assignRole('kasir');
        $kasir->update(['outlet_id' => $this->outlet->id]);
        Shift::create([
            'user_id' => $kasir->id,
            'outlet_id' => $this->outlet->id,
            'opened_at' => now(),
            'opening_cash' => 100000,
            'status' => Shift::STATUS_OPEN,
        ]);
        $product = Product::factory()->create(['selling_price' => 50000, 'stock' => 10]);

        $response = $this->actingAs($kasir)
            ->withHeader('Idempotency-Key', 'sync-abc-123')
            ->withHeader('X-Offline-Sync', '1')
            ->withHeader('Accept', 'application/json')
            ->postJson(route('kasir.store'), [
                'outlet_id' => $this->outlet->id,
                'items' => [['product_id' => $product->id, 'qty' => 1]],
                'payments' => [['method' => 'tunai', 'amount' => 55500]],
            ]);

        $response->assertCreated();
        $response->assertJsonStructure(['id', 'invoice_number', 'grand_total', 'receipt_url']);
        $this->assertSame(1, Sale::count());
    }
}
