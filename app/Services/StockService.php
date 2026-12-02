<?php

namespace App\Services;

use App\Models\Product;
use App\Models\StockMovement;
use App\Models\Warehouse;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class StockService
{
    /**
     * Stok produk di satu gudang (tabel pivot). 0 bila belum dialokasikan.
     */
    public function warehouseStock(Product $product, Warehouse $warehouse): int
    {
        $row = DB::table('product_warehouse')
            ->where('product_id', $product->id)
            ->where('warehouse_id', $warehouse->id)
            ->first();

        return $row ? (int) $row->stock : 0;
    }

    /**
     * Ubah stok produk di satu gudang sebesar $qtyChange (bisa negatif).
     * Stok total produk ikut berubah dengan selisih yang sama. Perubahan
     * dicatat sebagai mutasi. Semua di dalam satu transaksi database
     * dengan kunci baris supaya dua proses tidak berebut stok yang sama.
     */
    public function adjustStock(
        int $userId,
        Product $product,
        Warehouse $warehouse,
        int $qtyChange,
        string $type,
        ?string $referenceType = null,
        ?int $referenceId = null,
        ?string $notes = null,
    ): StockMovement {
        if ($qtyChange === 0) {
            throw ValidationException::withMessages(['qty' => 'Perubahan stok tidak boleh 0.']);
        }

        if (! in_array($type, StockMovement::TYPES, true)) {
            throw ValidationException::withMessages(['type' => 'Jenis mutasi tidak dikenal.']);
        }

        return DB::transaction(function () use ($userId, $product, $warehouse, $qtyChange, $type, $referenceType, $referenceId, $notes) {
            $lockedProduct = Product::lockForUpdate()->findOrFail($product->id);

            $pivot = DB::table('product_warehouse')
                ->where('product_id', $product->id)
                ->where('warehouse_id', $warehouse->id)
                ->lockForUpdate()
                ->first();

            $before = $pivot ? (int) $pivot->stock : 0;
            $after = $before + $qtyChange;

            if ($after < 0) {
                throw ValidationException::withMessages([
                    'qty' => 'Stok '.$lockedProduct->name.' di '.$warehouse->name.' tidak cukup (tersisa '.$before.').',
                ]);
            }

            if ($pivot) {
                DB::table('product_warehouse')
                    ->where('product_id', $product->id)
                    ->where('warehouse_id', $warehouse->id)
                    ->update(['stock' => $after, 'updated_at' => now()]);
            } else {
                DB::table('product_warehouse')->insert([
                    'product_id' => $product->id,
                    'warehouse_id' => $warehouse->id,
                    'stock' => $after,
                    'min_stock' => $lockedProduct->min_stock,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            $lockedProduct->increment('stock', $qtyChange);

            return StockMovement::create([
                'product_id' => $product->id,
                'warehouse_id' => $warehouse->id,
                'user_id' => $userId,
                'type' => $type,
                'qty_change' => $qtyChange,
                'stock_before' => $before,
                'stock_after' => $after,
                'reference_type' => $referenceType,
                'reference_id' => $referenceId,
                'notes' => $notes,
            ]);
        });
    }

    /**
     * Catat mutasi tanpa mengubah stok. Dipakai penjualan yang sudah
     * mengurangi stok lewat SaleService: riwayat tetap lengkap.
     */
    public function recordMovement(
        int $userId,
        Product $product,
        ?Warehouse $warehouse,
        int $qtyChange,
        string $type,
        ?string $referenceType = null,
        ?int $referenceId = null,
        ?string $notes = null,
    ): StockMovement {
        $before = null;
        $after = null;

        if ($warehouse) {
            $before = $this->warehouseStock($product, $warehouse);
            $after = max($before + $qtyChange, 0);
        }

        return StockMovement::create([
            'product_id' => $product->id,
            'warehouse_id' => $warehouse?->id,
            'user_id' => $userId,
            'type' => $type,
            'qty_change' => $qtyChange,
            'stock_before' => $before,
            'stock_after' => $after,
            'reference_type' => $referenceType,
            'reference_id' => $referenceId,
            'notes' => $notes,
        ]);
    }
}
