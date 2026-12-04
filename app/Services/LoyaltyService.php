<?php

namespace App\Services;

use App\Models\Customer;
use App\Models\PointTransaction;
use App\Models\Sale;
use Illuminate\Validation\ValidationException;

class LoyaltyService
{
    /** Satu poin per kelipatan Rp10.000 grand total. */
    public const RUPIAH_PER_POINT = 10000;

    /** Satu poin bernilai Rp100 saat ditukar. */
    public const RUPIAH_PER_POINT_REDEEM = 100;

    /**
     * Poin yang didapat member dari satu transaksi.
     * Bukan member tidak mendapat poin.
     */
    public function earnedPoints(?Customer $customer, float $grandTotal): int
    {
        if (! $customer || ! $customer->is_member) {
            return 0;
        }

        return (int) floor($grandTotal / self::RUPIAH_PER_POINT);
    }

    /**
     * Nilai rupiah dari sejumlah poin yang ditukar.
     */
    public function redeemValue(int $points): float
    {
        return (float) $points * self::RUPIAH_PER_POINT_REDEEM;
    }

    /**
     * Tentukan berapa poin yang benar-benar bisa ditukar: tidak melebihi
     * poin pelanggan dan tidak melebihi nilai belanja setelah promo.
     * Nilai belanja dalam rupiah, dibulatkan ke bawah per 100 rupiah.
     */
    public function effectiveRedeemPoints(Customer $customer, int $requested, float $amountAfterPromo): int
    {
        if (! $customer->is_member) {
            throw ValidationException::withMessages(['points_redeemed' => 'Hanya member yang bisa menukar poin.']);
        }

        if ($requested < 0) {
            throw ValidationException::withMessages(['points_redeemed' => 'Jumlah poin yang ditukar tidak boleh negatif.']);
        }

        if ($requested > $customer->points) {
            throw ValidationException::withMessages(['points_redeemed' => 'Poin pelanggan hanya '.$customer->points.'.']);
        }

        $maxByAmount = (int) floor($amountAfterPromo / self::RUPIAH_PER_POINT_REDEEM);

        return min($requested, $maxByAmount);
    }

    /**
     * Tambah poin perolehan ke pelanggan dan catat riwayatnya.
     * Panggil di dalam transaksi checkout, setelah transaksi selesai.
     */
    public function awardEarnedPoints(Customer $customer, Sale $sale, int $points): void
    {
        if ($points <= 0) {
            return;
        }

        $customer->lockForUpdate()->findOrFail($customer->id);
        $customer->increment('points', $points);

        PointTransaction::create([
            'customer_id' => $customer->id,
            'sale_id' => $sale->id,
            'type' => PointTransaction::TYPE_EARN,
            'points' => $points,
            'balance_after' => $customer->fresh()->points,
            'note' => 'Poin dari '.$sale->invoice_number,
        ]);
    }

    /**
     * Kurangi poin yang ditukar pelanggan dan catat riwayatnya.
     * Panggil di dalam transaksi checkout, sebelum transaksi selesai.
     */
    public function redeemPoints(Customer $customer, Sale $sale, int $points): void
    {
        if ($points <= 0) {
            return;
        }

        $customer->lockForUpdate()->findOrFail($customer->id);

        if ($customer->points < $points) {
            throw ValidationException::withMessages(['points_redeemed' => 'Poin pelanggan hanya '.$customer->points.'.']);
        }

        $customer->decrement('points', $points);

        PointTransaction::create([
            'customer_id' => $customer->id,
            'sale_id' => $sale->id,
            'type' => PointTransaction::TYPE_REDEEM,
            'points' => -$points,
            'balance_after' => $customer->fresh()->points,
            'note' => 'Tukar poin di '.$sale->invoice_number,
        ]);
    }

    /**
     * Balikkan efek poin saat transaksi dibatalkan: poin perolehan dihapus
     * (tidak sampai saldo negatif) dan poin yang ditukar dikembalikan.
     */
    public function reverseForVoid(Customer $customer, Sale $sale): void
    {
        $customer->lockForUpdate()->findOrFail($customer->id);

        if ($sale->points_earned > 0) {
            $taken = min($sale->points_earned, $customer->points);
            $customer->decrement('points', $taken);

            PointTransaction::create([
                'customer_id' => $customer->id,
                'sale_id' => $sale->id,
                'type' => PointTransaction::TYPE_EARN,
                'points' => -$taken,
                'balance_after' => $customer->fresh()->points,
                'note' => 'Pembatalan '.$sale->invoice_number.' (poin perolehan dihapus)',
            ]);
        }

        if ($sale->points_redeemed > 0) {
            $customer->increment('points', $sale->points_redeemed);

            PointTransaction::create([
                'customer_id' => $customer->id,
                'sale_id' => $sale->id,
                'type' => PointTransaction::TYPE_REDEEM,
                'points' => $sale->points_redeemed,
                'balance_after' => $customer->fresh()->points,
                'note' => 'Pembatalan '.$sale->invoice_number.' (poin ditukar dikembalikan)',
            ]);
        }
    }
}
