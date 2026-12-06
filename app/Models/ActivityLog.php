<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class ActivityLog extends Model
{
    use HasFactory;

    public const ACTION_LOGIN = 'login';

    public const ACTION_PENJUALAN_DIBUAT = 'penjualan-dibuat';

    public const ACTION_PENJUALAN_DIBATALKAN = 'penjualan-dibatalkan';

    public const ACTION_SHIFT_DIBUKA = 'shift-dibuka';

    public const ACTION_SHIFT_DITUTUP = 'shift-ditutup';

    public const ACTION_PENGGUNA_DIBUAT = 'pengguna-dibuat';

    public const ACTION_PENGGUNA_DIUBAH = 'pengguna-diubah';

    public const ACTION_PENGGUNA_DIHAPUS = 'pengguna-dihapus';

    protected $fillable = [
        'user_id',
        'outlet_id',
        'action',
        'subject_type',
        'subject_id',
        'description',
        'ip_address',
        'properties',
    ];

    protected function casts(): array
    {
        return [
            'properties' => 'array',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function outlet(): BelongsTo
    {
        return $this->belongsTo(Outlet::class);
    }

    public function subject(): MorphTo
    {
        return $this->morphTo(__FUNCTION__, 'subject_type', 'subject_id');
    }
}
