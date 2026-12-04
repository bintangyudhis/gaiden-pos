<?php

namespace Tests\Unit;

use App\Models\Customer;
use App\Models\Sale;
use App\Services\LoyaltyService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class LoyaltyServiceTest extends TestCase
{
    use RefreshDatabase;

    private LoyaltyService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = app(LoyaltyService::class);
    }

    public function test_member_dapat_satu_poin_per_sepuluh_ribu(): void
    {
        $customer = Customer::factory()->create(['is_member' => true]);

        $this->assertSame(10, $this->service->earnedPoints($customer, 105000));
        $this->assertSame(0, $this->service->earnedPoints($customer, 9999));
    }

    public function test_bukan_member_tidak_dapat_poin(): void
    {
        $customer = Customer::factory()->create(['is_member' => false]);

        $this->assertSame(0, $this->service->earnedPoints($customer, 100000));
        $this->assertSame(0, $this->service->earnedPoints(null, 100000));
    }

    public function test_satu_poin_bernilai_seratus_rupiah(): void
    {
        $this->assertSame(5000.0, $this->service->redeemValue(50));
        $this->assertSame(0.0, $this->service->redeemValue(0));
    }

    public function test_tukar_poin_dibatasi_nilai_belanja(): void
    {
        $customer = Customer::factory()->create(['is_member' => true, 'points' => 100]);

        $this->assertSame(30, $this->service->effectiveRedeemPoints($customer, 100, 3000));
        $this->assertSame(50, $this->service->effectiveRedeemPoints($customer, 50, 100000));
    }

    public function test_tukar_poin_melebihi_saldo_ditolak(): void
    {
        $customer = Customer::factory()->create(['is_member' => true, 'points' => 10]);

        $this->expectException(ValidationException::class);

        $this->service->effectiveRedeemPoints($customer, 11, 100000);
    }

    public function test_tukar_poin_ditolak_untuk_bukan_member(): void
    {
        $customer = Customer::factory()->create(['is_member' => false, 'points' => 100]);

        $this->expectException(ValidationException::class);

        $this->service->effectiveRedeemPoints($customer, 10, 100000);
    }

    public function test_award_menambah_poin_dan_mencatat_riwayat(): void
    {
        $customer = Customer::factory()->create(['is_member' => true, 'points' => 5]);
        $sale = Sale::factory()->create(['customer_id' => $customer->id]);

        $this->service->awardEarnedPoints($customer, $sale, 10);

        $this->assertSame(15, $customer->fresh()->points);
        $this->assertDatabaseHas('point_transactions', [
            'customer_id' => $customer->id,
            'sale_id' => $sale->id,
            'type' => 'earn',
            'points' => 10,
            'balance_after' => 15,
        ]);
    }

    public function test_redeem_mengurangi_poin_dan_mencatat_riwayat_negatif(): void
    {
        $customer = Customer::factory()->create(['is_member' => true, 'points' => 50]);
        $sale = Sale::factory()->create(['customer_id' => $customer->id]);

        $this->service->redeemPoints($customer, $sale, 20);

        $this->assertSame(30, $customer->fresh()->points);
        $this->assertDatabaseHas('point_transactions', [
            'customer_id' => $customer->id,
            'sale_id' => $sale->id,
            'type' => 'redeem',
            'points' => -20,
            'balance_after' => 30,
        ]);
    }

    public function test_reverse_void_menghapus_poin_perolehan_dan_mengembalikan_tukaran(): void
    {
        $customer = Customer::factory()->create(['is_member' => true, 'points' => 40]);
        $sale = Sale::factory()->create([
            'customer_id' => $customer->id,
            'points_earned' => 10,
            'points_redeemed' => 20,
        ]);

        $this->service->reverseForVoid($customer, $sale);

        $this->assertSame(50, $customer->fresh()->points);
        $this->assertDatabaseHas('point_transactions', [
            'customer_id' => $customer->id,
            'sale_id' => $sale->id,
            'type' => 'earn',
            'points' => -10,
            'balance_after' => 30,
        ]);
        $this->assertDatabaseHas('point_transactions', [
            'customer_id' => $customer->id,
            'sale_id' => $sale->id,
            'type' => 'redeem',
            'points' => 20,
            'balance_after' => 50,
        ]);
    }

    public function test_reverse_void_tidak_membuat_saldo_negatif(): void
    {
        $customer = Customer::factory()->create(['is_member' => true, 'points' => 3]);
        $sale = Sale::factory()->create([
            'customer_id' => $customer->id,
            'points_earned' => 10,
            'points_redeemed' => 0,
        ]);

        $this->service->reverseForVoid($customer, $sale);

        $this->assertSame(0, $customer->fresh()->points);
        $this->assertDatabaseHas('point_transactions', [
            'customer_id' => $customer->id,
            'sale_id' => $sale->id,
            'type' => 'earn',
            'points' => -3,
            'balance_after' => 0,
        ]);
    }
}
