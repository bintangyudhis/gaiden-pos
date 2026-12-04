<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Sale extends Model
{
    use HasFactory;

    public const STATUS_HELD = 'held';

    public const STATUS_COMPLETED = 'completed';

    public const STATUS_VOIDED = 'voided';

    public const TAX_RATE = 0.11;

    public const PAYMENT_METHODS = ['tunai', 'transfer', 'qris', 'debit', 'kartu'];

    protected $fillable = [
        'outlet_id',
        'user_id',
        'customer_id',
        'invoice_number',
        'status',
        'subtotal',
        'discount_total',
        'global_discount_percent',
        'tax_total',
        'tax_mode',
        'tax_enabled',
        'grand_total',
        'paid_total',
        'change_total',
        'held_label',
        'notes',
        'completed_at',
        'voided_at',
        'void_reason',
        'promo_id',
        'promo_code',
        'promo_discount',
        'points_redeemed',
        'points_earned',
    ];

    protected function casts(): array
    {
        return [
            'subtotal' => 'decimal:2',
            'discount_total' => 'decimal:2',
            'global_discount_percent' => 'decimal:2',
            'tax_total' => 'decimal:2',
            'tax_enabled' => 'boolean',
            'grand_total' => 'decimal:2',
            'paid_total' => 'decimal:2',
            'change_total' => 'decimal:2',
            'promo_discount' => 'decimal:2',
            'completed_at' => 'datetime',
            'voided_at' => 'datetime',
        ];
    }

    public function outlet(): BelongsTo
    {
        return $this->belongsTo(Outlet::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(SaleItem::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function promo(): BelongsTo
    {
        return $this->belongsTo(Promo::class);
    }

    public function pointTransactions(): HasMany
    {
        return $this->hasMany(PointTransaction::class);
    }

    public function isHeld(): bool
    {
        return $this->status === self::STATUS_HELD;
    }

    public function isCompleted(): bool
    {
        return $this->status === self::STATUS_COMPLETED;
    }

    public function isVoided(): bool
    {
        return $this->status === self::STATUS_VOIDED;
    }

    public function scopeCompleted($query)
    {
        return $query->where('status', self::STATUS_COMPLETED);
    }

    public function scopeHeld($query)
    {
        return $query->where('status', self::STATUS_HELD);
    }
}
