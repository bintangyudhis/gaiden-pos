<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Purchase extends Model
{
    use HasFactory;

    public const STATUS_DRAFT = 'draft';

    public const STATUS_ORDERED = 'dipesan';

    public const STATUS_PARTIALLY_RECEIVED = 'diterima_sebagian';

    public const STATUS_RECEIVED = 'diterima';

    public const STATUS_CANCELLED = 'dibatalkan';

    public const LABELS = [
        self::STATUS_DRAFT => 'Draf',
        self::STATUS_ORDERED => 'Dipesan',
        self::STATUS_PARTIALLY_RECEIVED => 'Diterima sebagian',
        self::STATUS_RECEIVED => 'Diterima',
        self::STATUS_CANCELLED => 'Dibatalkan',
    ];

    public const PAYMENT_METHODS = ['tunai', 'transfer', 'qris', 'debit', 'kartu'];

    public const PAYMENT_METHOD_LABELS = [
        'tunai' => 'Tunai',
        'transfer' => 'Transfer bank',
        'qris' => 'QRIS',
        'debit' => 'Debit',
        'kartu' => 'Kartu kredit',
    ];

    protected $fillable = [
        'number',
        'supplier_id',
        'warehouse_id',
        'created_by',
        'status',
        'purchase_date',
        'due_date',
        'subtotal',
        'discount_amount',
        'tax_percent',
        'tax_amount',
        'total',
        'paid_amount',
        'notes',
        'ordered_at',
        'received_at',
        'cancelled_at',
    ];

    protected function casts(): array
    {
        return [
            'purchase_date' => 'date',
            'due_date' => 'date',
            'subtotal' => 'decimal:2',
            'discount_amount' => 'decimal:2',
            'tax_percent' => 'decimal:2',
            'tax_amount' => 'decimal:2',
            'total' => 'decimal:2',
            'paid_amount' => 'decimal:2',
            'ordered_at' => 'datetime',
            'received_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function items(): HasMany
    {
        return $this->hasMany(PurchaseItem::class);
    }

    public function receipts(): HasMany
    {
        return $this->hasMany(PurchaseReceipt::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(PurchasePayment::class);
    }

    public function isDraft(): bool
    {
        return $this->status === self::STATUS_DRAFT;
    }

    public function isOrdered(): bool
    {
        return $this->status === self::STATUS_ORDERED;
    }

    public function isPartiallyReceived(): bool
    {
        return $this->status === self::STATUS_PARTIALLY_RECEIVED;
    }

    public function isReceived(): bool
    {
        return $this->status === self::STATUS_RECEIVED;
    }

    public function canReceive(): bool
    {
        return in_array($this->status, [self::STATUS_ORDERED, self::STATUS_PARTIALLY_RECEIVED], true);
    }

    /**
     * Sisa hutang ke pemasok untuk PO ini: total dikurangi yang sudah dibayar.
     */
    public function remainingAmount(): float
    {
        return max((float) $this->total - (float) $this->paid_amount, 0);
    }

    public function isPaid(): bool
    {
        return $this->remainingAmount() <= 0 && (float) $this->total > 0;
    }

    /**
     * Jatuh tempo bila ada tanggal jatuh tempo yang sudah lewat dan hutang belum lunas.
     */
    public function isOverdue(): bool
    {
        return $this->due_date !== null
            && $this->due_date->isPast()
            && ! $this->isPaid()
            && $this->status !== self::STATUS_CANCELLED;
    }

    public function label(): string
    {
        return self::LABELS[$this->status] ?? $this->status;
    }
}
