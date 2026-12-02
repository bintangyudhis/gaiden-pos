<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StockOpnameItem extends Model
{
    use HasFactory;

    protected $fillable = ['stock_opname_id', 'product_id', 'recorded_stock', 'counted_stock'];

    protected function casts(): array
    {
        return [
            'recorded_stock' => 'integer',
            'counted_stock' => 'integer',
        ];
    }

    public function opname(): BelongsTo
    {
        return $this->belongsTo(StockOpname::class, 'stock_opname_id');
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function difference(): ?int
    {
        if ($this->counted_stock === null) {
            return null;
        }

        return $this->counted_stock - $this->recorded_stock;
    }
}
