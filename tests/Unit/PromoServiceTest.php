<?php

namespace Tests\Unit;

use App\Models\Customer;
use App\Models\Promo;
use App\Services\PromoService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class PromoServiceTest extends TestCase
{
    use RefreshDatabase;

    private PromoService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = app(PromoService::class);
    }

    private function makePromo(array $overrides = []): Promo
    {
        return Promo::create(array_merge([
            'code' => 'HEMAT10',
            'name' => 'Hemat 10%',
            'type' => 'persen',
            'value' => 10,
            'min_purchase' => 100000,
            'max_discount' => 50000,
            'is_active' => true,
            'is_member_only' => false,
        ], $overrides));
    }

    public function test_diskon_persen_dibatasi_max_discount(): void
    {
        $promo = $this->makePromo();

        $this->assertSame(50000.0, $this->service->calculateDiscount($promo, 600000));
    }

    public function test_diskon_persen_tanpa_max_discount(): void
    {
        $promo = $this->makePromo(['max_discount' => null]);

        $this->assertSame(20000.0, $this->service->calculateDiscount($promo, 200000));
    }

    public function test_diskon_nominal_dibatasi_subtotal(): void
    {
        $promo = $this->makePromo([
            'code' => 'GAIDEN5K',
            'type' => 'nominal',
            'value' => 5000,
            'min_purchase' => 0,
        ]);

        $this->assertSame(5000.0, $this->service->calculateDiscount($promo, 50000));
        $this->assertSame(3000.0, $this->service->calculateDiscount($promo, 3000));
    }

    public function test_kode_tidak_dikenal_ditolak(): void
    {
        $this->expectException(ValidationException::class);

        $this->service->validateCode('TIDAKADA', 200000);
    }

    public function test_promo_nonaktif_ditolak(): void
    {
        $this->makePromo(['is_active' => false]);

        $this->expectException(ValidationException::class);

        $this->service->validateCode('HEMAT10', 200000);
    }

    public function test_belanja_di_bawah_minimum_ditolak(): void
    {
        $this->makePromo();

        $this->expectException(ValidationException::class);

        $this->service->validateCode('HEMAT10', 99999);
    }

    public function test_promo_kedaluwarsa_ditolak(): void
    {
        $this->makePromo(['ends_at' => now()->subDay()]);

        $this->expectException(ValidationException::class);

        $this->service->validateCode('HEMAT10', 200000);
    }

    public function test_promo_belum_berlaku_ditolak(): void
    {
        $this->makePromo(['starts_at' => now()->addDay()]);

        $this->expectException(ValidationException::class);

        $this->service->validateCode('HEMAT10', 200000);
    }

    public function test_kuota_habis_ditolak(): void
    {
        $this->makePromo(['usage_limit' => 2, 'used_count' => 2]);

        $this->expectException(ValidationException::class);

        $this->service->validateCode('HEMAT10', 200000);
    }

    public function test_promo_member_ditolak_untuk_bukan_member(): void
    {
        $this->makePromo(['is_member_only' => true, 'min_purchase' => 0]);
        $customer = Customer::factory()->create(['is_member' => false]);

        $this->expectException(ValidationException::class);

        $this->service->validateCode('HEMAT10', 200000, $customer);
    }

    public function test_promo_member_lolos_untuk_member(): void
    {
        $this->makePromo(['is_member_only' => true, 'min_purchase' => 0]);
        $customer = Customer::factory()->create(['is_member' => true]);

        $promo = $this->service->validateCode('HEMAT10', 200000, $customer);

        $this->assertSame('HEMAT10', $promo->code);
    }

    public function test_kode_tidak_peka_huruf_besar_kecil(): void
    {
        $this->makePromo(['min_purchase' => 0]);

        $promo = $this->service->validateCode('hemat10', 200000);

        $this->assertSame('HEMAT10', $promo->code);
    }

    public function test_mark_used_menaikkan_used_count(): void
    {
        $promo = $this->makePromo(['min_purchase' => 0]);

        $this->service->markUsed($promo);

        $this->assertSame(1, $promo->fresh()->used_count);
    }

    public function test_refund_usage_menurunkan_used_count(): void
    {
        $promo = $this->makePromo(['min_purchase' => 0, 'used_count' => 3]);

        $this->service->refundUsage($promo);

        $this->assertSame(2, $promo->fresh()->used_count);
    }
}
