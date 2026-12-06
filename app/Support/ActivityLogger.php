<?php

namespace App\Support;

use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/**
 * Pencatat jejak aktivitas penting: siapa, melakukan apa, di outlet
 * mana, terhadap data apa. Dipakai untuk audit: penjualan, shift,
 * pengguna, dan login. Log tidak pernah dihapus dari aplikasi.
 */
class ActivityLogger
{
    public static function log(
        ?User $user,
        string $action,
        string $description,
        ?Model $subject = null,
        array $properties = [],
    ): ActivityLog {
        $outletId = null;

        if ($subject && isset($subject->outlet_id)) {
            $outletId = (int) $subject->outlet_id;
        } elseif ($user && isset($user->outlet_id) && $user->outlet_id) {
            $outletId = (int) $user->outlet_id;
        }

        return ActivityLog::create([
            'user_id' => $user?->id,
            'outlet_id' => $outletId,
            'action' => $action,
            'subject_type' => $subject ? $subject->getMorphClass() : null,
            'subject_id' => $subject?->getKey(),
            'description' => $description,
            'ip_address' => request()->ip(),
            'properties' => $properties ?: null,
        ]);
    }
}
