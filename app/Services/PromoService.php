<?php

namespace App\Services;

use App\Models\Customer;
use App\Models\Promo;
use Illuminate\Validation\ValidationException;

class PromoService
{
    /**
     * Cari promo berdasarkan kode dan validasi terhadap jumlah belanja,
     * masa berlaku, kuota, status, dan keanggotaan pelanggan.
     *
     * @param  float  $amount  Jumlah belanja setelah diskon global (dasar potong promo).
     */
    public function validateCode(string $code, float $amount, ?Customer $customer = null): Promo
    {
        $promo = Promo::where('code', strtoupper(trim($code)))->first();

        if (! $promo) {
            throw ValidationException::withMessages(['promo_code' => 'Kode promo tidak ditemukan.']);
        }

        if (! $promo->is_active) {
            throw ValidationException::withMessages(['promo_code' => 'Kode promo '.$promo->code.' sudah tidak aktif.']);
        }

        if ($promo->is_member_only && ! ($customer && $customer->is_member)) {
            throw ValidationException::withMessages(['promo_code' => 'Kode promo '.$promo->code.' khusus member.']);
        }

        if ($promo->starts_at && now()->lt($promo->starts_at)) {
            throw ValidationException::withMessages(['promo_code' => 'Kode promo '.$promo->code.' belum berlaku.']);
        }

        if ($promo->ends_at && now()->gt($promo->ends_at)) {
            throw ValidationException::withMessages(['promo_code' => 'Kode promo '.$promo->code.' sudah kedaluwarsa.']);
        }

        if ($promo->usage_limit !== null && $promo->used_count >= $promo->usage_limit) {
            throw ValidationException::withMessages(['promo_code' => 'Kuota kode promo '.$promo->code.' sudah habis.']);
        }

        if ($amount < (float) $promo->min_purchase) {
            throw ValidationException::withMessages(['promo_code' => 'Belanja minimal Rp'.number_format((float) $promo->min_purchase, 0, ',', '.').' untuk kode promo '.$promo->code.'.']);
        }

        return $promo;
    }

    /**
     * Hitung nominal diskon promo dari jumlah belanja.
     * Persen dibatasi max_discount, nominal dibatasi jumlah belanja.
     */
    public function calculateDiscount(Promo $promo, float $amount): float
    {
        if ($promo->isPercent()) {
            $discount = round($amount * (float) $promo->value / 100, 2);

            if ($promo->max_discount !== null) {
                $discount = min($discount, (float) $promo->max_discount);
            }

            return min($discount, $amount);
        }

        return min((float) $promo->value, $amount);
    }

    /**
     * Tandai promo dipakai satu kali. Panggil di dalam transaksi checkout.
     */
    public function markUsed(Promo $promo): void
    {
        Promo::lockForUpdate()->findOrFail($promo->id)->increment('used_count');
    }

    /**
     * Kembalikan satu pemakaian promo (saat transaksi dibatalkan).
     */
    public function refundUsage(Promo $promo): void
    {
        $locked = Promo::lockForUpdate()->findOrFail($promo->id);

        if ($locked->used_count > 0) {
            $locked->decrement('used_count');
        }
    }
}
