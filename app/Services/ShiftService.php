<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\Payment;
use App\Models\Sale;
use App\Models\Shift;
use App\Models\User;
use App\Support\ActivityLogger;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ShiftService
{
    public function currentShift(int $userId): ?Shift
    {
        return Shift::open()->where('user_id', $userId)->latest('opened_at')->first();
    }

    /**
     * Buka shift baru. Satu pengguna hanya boleh punya satu shift terbuka.
     */
    public function openShift(int $userId, int $outletId, float $openingCash, ?string $notes = null): Shift
    {
        $user = User::findOrFail($userId);

        $open = $this->currentShift($user->id);

        if ($open) {
            throw ValidationException::withMessages([
                'shift' => 'Masih ada shift terbuka di '.$open->outlet->name.'. Tutup shift itu dulu sebelum buka yang baru.',
            ]);
        }

        $shift = Shift::create([
            'user_id' => $user->id,
            'outlet_id' => $outletId,
            'opened_at' => now(),
            'opening_cash' => round($openingCash, 2),
            'status' => Shift::STATUS_OPEN,
            'notes' => $notes,
        ]);

        ActivityLogger::log(
            $user,
            ActivityLog::ACTION_SHIFT_DIBUKA,
            'Shift dibuka di '.$shift->outlet->name.' dengan modal awal Rp'.number_format($openingCash, 0, ',', '.').'.',
            $shift,
            ['opening_cash' => round($openingCash, 2)],
        );

        return $shift;
    }

    /**
     * Tutup shift: hitung kas tunai yang seharusnya ada di laci
     * (modal awal + semua pembayaran tunai selama shift), lalu selisihnya.
     */
    public function closeShift(Shift $shift, float $closingCash, ?string $notes = null): Shift
    {
        if (! $shift->isOpen()) {
            throw ValidationException::withMessages(['shift' => 'Shift ini sudah ditutup.']);
        }

        $closed = DB::transaction(function () use ($shift, $closingCash, $notes) {
            $closedAt = now();
            $expected = $this->expectedCash($shift, $closedAt);

            $shift->update([
                'closed_at' => $closedAt,
                'closing_cash' => round($closingCash, 2),
                'expected_cash' => $expected,
                'difference' => round($closingCash - $expected, 2),
                'status' => Shift::STATUS_CLOSED,
                'notes' => $notes ?? $shift->notes,
            ]);

            return $shift->fresh();
        });

        ActivityLogger::log(
            $closed->user,
            ActivityLog::ACTION_SHIFT_DITUTUP,
            'Shift di '.$closed->outlet->name.' ditutup, selisih kas Rp'.number_format((float) $closed->difference, 0, ',', '.').'.',
            $closed,
            [
                'expected_cash' => (float) $closed->expected_cash,
                'closing_cash' => (float) $closed->closing_cash,
                'difference' => (float) $closed->difference,
            ],
        );

        return $closed;
    }

    /**
     * Kas yang seharusnya ada: modal awal + pembayaran tunai dari
     * transaksi selesai milik kasir ini di outlet ini selama shift.
     * Transaksi batal tidak masuk karena statusnya bukan selesai.
     */
    public function expectedCash(Shift $shift, ?\DateTimeInterface $until = null): float
    {
        $until = $until ?? now();

        $tunai = (float) Payment::where('method', 'tunai')
            ->whereHas('sale', fn ($q) => $q
                ->where('status', Sale::STATUS_COMPLETED)
                ->where('user_id', $shift->user_id)
                ->where('outlet_id', $shift->outlet_id)
                ->whereBetween('completed_at', [$shift->opened_at, $until]))
            ->sum('amount');

        return round((float) $shift->opening_cash + $tunai, 2);
    }
}
