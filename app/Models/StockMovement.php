<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StockMovement extends Model
{
    use HasFactory;

    public const TYPE_SALE = 'penjualan';

    public const TYPE_SALE_VOID = 'pembatalan_penjualan';

    public const TYPE_TRANSFER_OUT = 'transfer_keluar';

    public const TYPE_TRANSFER_IN = 'transfer_masuk';

    public const TYPE_OPNAME = 'opname';

    public const TYPE_ADJUSTMENT = 'penyesuaian';

    public const TYPE_PURCHASE = 'pembelian';

    public const TYPES = [
        self::TYPE_SALE,
        self::TYPE_SALE_VOID,
        self::TYPE_TRANSFER_OUT,
        self::TYPE_TRANSFER_IN,
        self::TYPE_OPNAME,
        self::TYPE_ADJUSTMENT,
        self::TYPE_PURCHASE,
    ];

    public const LABELS = [
        self::TYPE_SALE => 'Penjualan',
        self::TYPE_SALE_VOID => 'Batal penjualan',
        self::TYPE_TRANSFER_OUT => 'Transfer keluar',
        self::TYPE_TRANSFER_IN => 'Transfer masuk',
        self::TYPE_OPNAME => 'Opname',
        self::TYPE_ADJUSTMENT => 'Penyesuaian',
        self::TYPE_PURCHASE => 'Pembelian',
    ];

    protected $fillable = [
        'product_id',
        'warehouse_id',
        'user_id',
        'type',
        'qty_change',
        'stock_before',
        'stock_after',
        'reference_type',
        'reference_id',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'qty_change' => 'integer',
            'stock_before' => 'integer',
            'stock_after' => 'integer',
        ];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function label(): string
    {
        return self::LABELS[$this->type] ?? $this->type;
    }
}
