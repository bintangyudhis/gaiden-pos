<?php

namespace App\Services;

use App\Models\IdempotencyKey;
use Illuminate\Database\QueryException;

class IdempotencyService
{
    public const ENDPOINT_API_SALE = 'api.v1.sales.store';

    public const ENDPOINT_WEB_SALE = 'kasir.store';

    /**
     * Cari kunci yang pernah dipakai pengguna ini di endpoint ini.
     * null bila kunci kosong atau belum pernah dipakai.
     */
    public function lookup(int $userId, ?string $key, string $endpoint): ?IdempotencyKey
    {
        if ($key === null || trim($key) === '') {
            return null;
        }

        return IdempotencyKey::where('user_id', $userId)
            ->where('key', $key)
            ->where('endpoint', $endpoint)
            ->first();
    }

    /**
     * Klaim kunci sebelum transaksi diproses. Mengembalikan null bila
     * kunci sudah diklaim pengguna lain di saat bersamaan (balapan),
     * supaya pemanggil membaca ulang dan tidak membuat transaksi kedua.
     */
    public function claim(int $userId, string $key, string $endpoint): ?IdempotencyKey
    {
        try {
            return IdempotencyKey::create([
                'user_id' => $userId,
                'key' => $key,
                'endpoint' => $endpoint,
            ]);
        } catch (QueryException) {
            return null;
        }
    }

    /**
     * Simpan hasil transaksi supaya kirim ulang kunci yang sama
     * mengembalikan respons yang sama tanpa transaksi baru.
     */
    public function complete(IdempotencyKey $record, int $status, ?array $body, ?int $saleId): void
    {
        $record->update([
            'response_status' => $status,
            'response_body' => $body,
            'sale_id' => $saleId,
        ]);
    }
}
