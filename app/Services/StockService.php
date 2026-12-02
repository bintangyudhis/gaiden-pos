<?php

namespace App\Services;

use App\Models\Product;
use App\Models\StockMovement;
use App\Models\StockOpname;
use App\Models\StockTransfer;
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
        ?int $stockBefore = null,
        ?int $stockAfter = null,
    ): StockMovement {
        if ($warehouse && $stockBefore === null) {
            $stockBefore = $this->warehouseStock($product, $warehouse);
            $stockAfter = max($stockBefore + $qtyChange, 0);
        }

        $before = $warehouse ? $stockBefore : null;
        $after = $warehouse ? $stockAfter : null;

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

    /**
     * Buat transfer draf antar gudang. Stok belum bergerak sampai dikirim.
     *
     * @param  array{from_warehouse_id: int, to_warehouse_id: int, items: array<int, array{product_id: int, qty: int}>, notes?: string|null}  $data
     */
    public function createTransfer(int $userId, array $data): StockTransfer
    {
        if ((int) $data['from_warehouse_id'] === (int) $data['to_warehouse_id']) {
            throw ValidationException::withMessages(['to_warehouse_id' => 'Gudang tujuan harus berbeda dari gudang asal.']);
        }

        $from = Warehouse::findOrFail($data['from_warehouse_id']);
        $to = Warehouse::findOrFail($data['to_warehouse_id']);
        $items = $this->resolveTransferItems($data['items'] ?? []);

        return DB::transaction(function () use ($userId, $from, $to, $items, $data) {
            $transfer = StockTransfer::create([
                'number' => $this->generateNumber('TRF', StockTransfer::class),
                'from_warehouse_id' => $from->id,
                'to_warehouse_id' => $to->id,
                'created_by' => $userId,
                'status' => StockTransfer::STATUS_DRAFT,
                'notes' => $data['notes'] ?? null,
            ]);

            foreach ($items as $item) {
                $transfer->items()->create([
                    'product_id' => $item['product_id'],
                    'qty' => $item['qty'],
                ]);
            }

            return $transfer->fresh('items');
        });
    }

    /**
     * Kirim transfer: stok keluar dari gudang asal dalam satu transaksi.
     * Barang baru masuk gudang tujuan setelah transfer diterima.
     */
    public function sendTransfer(int $userId, StockTransfer $transfer): StockTransfer
    {
        if (! $transfer->isDraft()) {
            throw ValidationException::withMessages(['transfer' => 'Hanya transfer draf yang bisa dikirim.']);
        }

        return DB::transaction(function () use ($userId, $transfer) {
            $transfer->load('items.product', 'fromWarehouse');

            foreach ($transfer->items as $item) {
                $this->adjustStock(
                    $userId,
                    $item->product,
                    $transfer->fromWarehouse,
                    -$item->qty,
                    StockMovement::TYPE_TRANSFER_OUT,
                    'transfer',
                    $transfer->id,
                    'Transfer '.$transfer->number.' ke '.$transfer->toWarehouse->name,
                );
            }

            $transfer->update([
                'status' => StockTransfer::STATUS_SENT,
                'sent_at' => now(),
            ]);

            return $transfer->fresh('items');
        });
    }

    /**
     * Terima transfer: stok masuk ke gudang tujuan dalam satu transaksi.
     */
    public function receiveTransfer(int $userId, StockTransfer $transfer): StockTransfer
    {
        if (! $transfer->isSent()) {
            throw ValidationException::withMessages(['transfer' => 'Hanya transfer yang sudah dikirim yang bisa diterima.']);
        }

        return DB::transaction(function () use ($userId, $transfer) {
            $transfer->load('items.product', 'toWarehouse');

            foreach ($transfer->items as $item) {
                $this->adjustStock(
                    $userId,
                    $item->product,
                    $transfer->toWarehouse,
                    $item->qty,
                    StockMovement::TYPE_TRANSFER_IN,
                    'transfer',
                    $transfer->id,
                    'Transfer '.$transfer->number.' dari '.$transfer->fromWarehouse->name,
                );
            }

            $transfer->update([
                'status' => StockTransfer::STATUS_RECEIVED,
                'received_at' => now(),
            ]);

            return $transfer->fresh('items');
        });
    }

    /**
     * Batalkan transfer. Draf dibatalkan begitu saja; transfer yang sudah
     * dikirim mengembalikan dulu stok ke gudang asal.
     */
    public function cancelTransfer(int $userId, StockTransfer $transfer): StockTransfer
    {
        if ($transfer->isReceived()) {
            throw ValidationException::withMessages(['transfer' => 'Transfer yang sudah diterima tidak bisa dibatalkan.']);
        }

        if ($transfer->status === StockTransfer::STATUS_CANCELLED) {
            throw ValidationException::withMessages(['transfer' => 'Transfer sudah dibatalkan.']);
        }

        return DB::transaction(function () use ($userId, $transfer) {
            if ($transfer->isSent()) {
                $transfer->load('items.product', 'fromWarehouse');

                foreach ($transfer->items as $item) {
                    $this->adjustStock(
                        $userId,
                        $item->product,
                        $transfer->fromWarehouse,
                        $item->qty,
                        StockMovement::TYPE_TRANSFER_IN,
                        'transfer',
                        $transfer->id,
                        'Batal transfer '.$transfer->number.', stok kembali ke '.$transfer->fromWarehouse->name,
                    );
                }
            }

            $transfer->update([
                'status' => StockTransfer::STATUS_CANCELLED,
                'cancelled_at' => now(),
            ]);

            return $transfer->fresh('items');
        });
    }

    /**
     * Buat opname draf: stok tercatat tiap produk disalin dari gudang
     * saat opname dibuat, jadi selisih dihitung terhadap angka itu.
     *
     * @param  array{warehouse_id: int, product_ids: array<int, int>, notes?: string|null}  $data
     */
    public function createOpname(int $userId, array $data): StockOpname
    {
        $warehouse = Warehouse::findOrFail($data['warehouse_id']);
        $productIds = array_values(array_unique(array_map('intval', $data['product_ids'] ?? [])));

        if (count($productIds) === 0) {
            throw ValidationException::withMessages(['product_ids' => 'Minimal satu produk.']);
        }

        $products = Product::active()->whereIn('id', $productIds)->get();

        if ($products->count() !== count($productIds)) {
            throw ValidationException::withMessages(['product_ids' => 'Ada produk yang tidak ditemukan atau tidak aktif.']);
        }

        return DB::transaction(function () use ($userId, $warehouse, $products, $data) {
            $opname = StockOpname::create([
                'number' => $this->generateNumber('OPN', StockOpname::class),
                'warehouse_id' => $warehouse->id,
                'created_by' => $userId,
                'status' => StockOpname::STATUS_DRAFT,
                'notes' => $data['notes'] ?? null,
            ]);

            foreach ($products as $product) {
                $opname->items()->create([
                    'product_id' => $product->id,
                    'recorded_stock' => $this->warehouseStock($product, $warehouse),
                ]);
            }

            return $opname->fresh('items');
        });
    }

    /**
     * Selesaikan opname: tiap barang yang hasil hitungnya berbeda
     * disesuaikan stoknya dan selisihnya dicatat sebagai mutasi opname.
     * Barang tanpa hasil hitung dilewati (dianggap sama dengan catatan).
     *
     * @param  array<int, array{product_id: int, counted_stock: int}>  $counts
     */
    public function completeOpname(int $userId, StockOpname $opname, array $counts): StockOpname
    {
        if (! $opname->isDraft()) {
            throw ValidationException::withMessages(['opname' => 'Hanya opname draf yang bisa diselesaikan.']);
        }

        $byProduct = [];

        foreach ($counts as $count) {
            $byProduct[(int) $count['product_id']] = (int) $count['counted_stock'];
        }

        return DB::transaction(function () use ($userId, $opname, $byProduct) {
            $opname->load('items.product', 'warehouse');

            foreach ($opname->items as $item) {
                if (! array_key_exists($item->product_id, $byProduct)) {
                    continue;
                }

                $counted = $byProduct[$item->product_id];

                if ($counted < 0) {
                    throw ValidationException::withMessages(['counts' => 'Hasil hitung tidak boleh negatif.']);
                }

                $item->update(['counted_stock' => $counted]);

                $difference = $counted - $item->recorded_stock;

                if ($difference !== 0) {
                    $this->adjustStock(
                        $userId,
                        $item->product,
                        $opname->warehouse,
                        $difference,
                        StockMovement::TYPE_OPNAME,
                        'opname',
                        $opname->id,
                        'Opname '.$opname->number.' (tercatat '.$item->recorded_stock.', hitung '.$counted.')',
                    );
                }
            }

            $opname->update([
                'status' => StockOpname::STATUS_COMPLETED,
                'completed_at' => now(),
            ]);

            return $opname->fresh('items');
        });
    }

    /**
     * Batalkan opname draf. Opname yang sudah selesai tidak bisa dibatalkan.
     */
    public function cancelOpname(StockOpname $opname): StockOpname
    {
        if (! $opname->isDraft()) {
            throw ValidationException::withMessages(['opname' => 'Hanya opname draf yang bisa dibatalkan.']);
        }

        $opname->update([
            'status' => StockOpname::STATUS_CANCELLED,
            'cancelled_at' => now(),
        ]);

        return $opname;
    }

    /**
     * @return array<int, array{product_id: int, qty: int}>
     */
    private function resolveTransferItems(array $items): array
    {
        if (count($items) === 0) {
            throw ValidationException::withMessages(['items' => 'Minimal satu barang.']);
        }

        $resolved = [];
        $seen = [];

        foreach ($items as $item) {
            $productId = (int) ($item['product_id'] ?? 0);
            $qty = (int) ($item['qty'] ?? 0);

            if (isset($seen[$productId])) {
                throw ValidationException::withMessages(['items' => 'Satu produk hanya boleh sekali per transfer.']);
            }

            $seen[$productId] = true;

            $product = Product::active()->find($productId);

            if (! $product) {
                throw ValidationException::withMessages(['items' => 'Produk tidak ditemukan atau tidak aktif.']);
            }

            if ($qty < 1) {
                throw ValidationException::withMessages(['items' => 'Jumlah tiap barang minimal 1.']);
            }

            $resolved[] = ['product_id' => $product->id, 'qty' => $qty];
        }

        return $resolved;
    }

    private function generateNumber(string $prefix, string $modelClass): string
    {
        $date = now()->format('Ymd');
        $base = $prefix.'-'.$date.'-';

        for ($attempt = 0; $attempt < 10; $attempt++) {
            $sequence = $modelClass::where('number', 'like', $base.'%')->count() + 1;
            $number = $base.str_pad((string) $sequence, 4, '0', STR_PAD_LEFT);

            if (! $modelClass::where('number', $number)->exists()) {
                return $number;
            }
        }

        throw ValidationException::withMessages(['number' => 'Gagal membuat nomor dokumen, coba lagi.']);
    }
}
