<?php

namespace App\Services;

use App\Models\Product;
use App\Models\Purchase;
use App\Models\PurchaseReceipt;
use App\Models\StockMovement;
use App\Models\Supplier;
use App\Models\Warehouse;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PurchaseService
{
    public function __construct(private StockService $stock) {}

    /**
     * Buat PO draf. Total dihitung server: subtotal item dikurangi
     * diskon global, ditambah pajak persen dari nilai setelah diskon.
     *
     * @param  array{supplier_id: int, warehouse_id: int, purchase_date: string, due_date?: string|null, discount_amount?: float, tax_percent?: float, items: array<int, array{product_id: int, qty: int, purchase_price: float, discount_amount?: float}>, notes?: string|null}  $data
     */
    public function createPurchase(int $userId, array $data): Purchase
    {
        $supplier = Supplier::findOrFail($data['supplier_id']);
        $warehouse = Warehouse::findOrFail($data['warehouse_id']);
        $items = $this->resolveItems($data['items'] ?? []);

        $subtotal = 0;

        foreach ($items as $item) {
            $subtotal += $item['subtotal'];
        }

        $discount = (float) ($data['discount_amount'] ?? 0);

        if ($discount < 0 || $discount > $subtotal) {
            throw ValidationException::withMessages(['discount_amount' => 'Diskon global tidak boleh melebihi subtotal.']);
        }

        $taxPercent = (float) ($data['tax_percent'] ?? 0);

        if ($taxPercent < 0 || $taxPercent > 100) {
            throw ValidationException::withMessages(['tax_percent' => 'Pajak harus antara 0 sampai 100 persen.']);
        }

        $taxAmount = round(($subtotal - $discount) * $taxPercent / 100, 2);
        $total = round($subtotal - $discount + $taxAmount, 2);

        return DB::transaction(function () use ($userId, $supplier, $warehouse, $items, $data, $subtotal, $discount, $taxPercent, $taxAmount, $total) {
            $purchase = Purchase::create([
                'number' => $this->generateNumber('PO', Purchase::class),
                'supplier_id' => $supplier->id,
                'warehouse_id' => $warehouse->id,
                'created_by' => $userId,
                'status' => Purchase::STATUS_DRAFT,
                'purchase_date' => $data['purchase_date'],
                'due_date' => $data['due_date'] ?? null,
                'subtotal' => $subtotal,
                'discount_amount' => $discount,
                'tax_percent' => $taxPercent,
                'tax_amount' => $taxAmount,
                'total' => $total,
                'paid_amount' => 0,
                'notes' => $data['notes'] ?? null,
            ]);

            foreach ($items as $item) {
                $purchase->items()->create([
                    'product_id' => $item['product_id'],
                    'qty_ordered' => $item['qty'],
                    'qty_received' => 0,
                    'purchase_price' => $item['purchase_price'],
                    'discount_amount' => $item['discount_amount'],
                    'subtotal' => $item['subtotal'],
                ]);
            }

            return $purchase->fresh('items');
        });
    }

    /**
     * Pesan PO draf ke pemasok. Stok belum bergerak sampai barang diterima.
     */
    public function orderPurchase(int $userId, Purchase $purchase): Purchase
    {
        if (! $purchase->isDraft()) {
            throw ValidationException::withMessages(['purchase' => 'Hanya PO draf yang bisa dipesan.']);
        }

        $purchase->update([
            'status' => Purchase::STATUS_ORDERED,
            'ordered_at' => now(),
        ]);

        return $purchase;
    }

    /**
     * Batalkan PO. PO yang sudah menerima barang sebagian atau penuh
     * tidak bisa dibatalkan; barang yang terlanjur masuk tetap tercatat.
     */
    public function cancelPurchase(Purchase $purchase): Purchase
    {
        if (! in_array($purchase->status, [Purchase::STATUS_DRAFT, Purchase::STATUS_ORDERED], true)) {
            throw ValidationException::withMessages(['purchase' => 'PO yang sudah diterima barang tidak bisa dibatalkan.']);
        }

        $purchase->update([
            'status' => Purchase::STATUS_CANCELLED,
            'cancelled_at' => now(),
        ]);

        return $purchase;
    }

    /**
     * Terima barang dari PO: buat dokumen penerimaan, tambah stok ke
     * gudang PO, catat mutasi pembelian. Terima sebagian boleh berulang
     * sampai semua item terpenuhi.
     *
     * @param  array<int, array{purchase_item_id: int, qty: int}>  $receipts
     */
    public function receivePurchase(int $userId, Purchase $purchase, array $receipts, ?string $notes = null): PurchaseReceipt
    {
        if (! $purchase->canReceive()) {
            throw ValidationException::withMessages(['purchase' => 'Hanya PO yang sudah dipesan yang bisa diterima barangnya.']);
        }

        $lines = $this->resolveReceiptLines($purchase, $receipts);

        return DB::transaction(function () use ($userId, $purchase, $lines, $notes) {
            $purchase->load('items.product', 'warehouse');

            $receipt = PurchaseReceipt::create([
                'number' => $this->generateNumber('TRM', PurchaseReceipt::class),
                'purchase_id' => $purchase->id,
                'warehouse_id' => $purchase->warehouse_id,
                'received_by' => $userId,
                'received_at' => now(),
                'notes' => $notes,
            ]);

            foreach ($lines as $line) {
                $receipt->items()->create([
                    'purchase_item_id' => $line['item']->id,
                    'product_id' => $line['item']->product_id,
                    'qty' => $line['qty'],
                ]);

                $this->stock->adjustStock(
                    $userId,
                    $line['item']->product,
                    $purchase->warehouse,
                    $line['qty'],
                    StockMovement::TYPE_PURCHASE,
                    'purchase_receipt',
                    $receipt->id,
                    'Penerimaan '.$receipt->number.' dari '.$purchase->number,
                );

                $line['item']->increment('qty_received', $line['qty']);
            }

            $allReceived = $purchase->items->every(fn ($item) => $item->fresh()->isFullyReceived());

            $purchase->update([
                'status' => $allReceived ? Purchase::STATUS_RECEIVED : Purchase::STATUS_PARTIALLY_RECEIVED,
                'received_at' => $allReceived ? now() : $purchase->received_at,
            ]);

            return $receipt->fresh('items');
        });
    }

    /**
     * Bayar hutang PO. Jumlah tidak boleh melebihi sisa hutang, dan
     * PO yang dibatalkan tidak bisa dibayar.
     *
     * @param  array{payment_date: string, amount: float, method: string, reference?: string|null, notes?: string|null}  $data
     */
    public function recordPayment(int $userId, Purchase $purchase, array $data): Purchase
    {
        if ($purchase->status === Purchase::STATUS_CANCELLED) {
            throw ValidationException::withMessages(['purchase' => 'PO yang dibatalkan tidak bisa dibayar.']);
        }

        $amount = (float) $data['amount'];

        if ($amount <= 0) {
            throw ValidationException::withMessages(['amount' => 'Jumlah bayar harus lebih dari 0.']);
        }

        if ($amount > $purchase->remainingAmount()) {
            throw ValidationException::withMessages(['amount' => 'Jumlah bayar melebihi sisa hutang Rp'.number_format($purchase->remainingAmount(), 0, ',', '.').'.']);
        }

        if (! in_array($data['method'], Purchase::PAYMENT_METHODS, true)) {
            throw ValidationException::withMessages(['method' => 'Metode bayar tidak dikenal.']);
        }

        return DB::transaction(function () use ($userId, $purchase, $data, $amount) {
            $purchase->payments()->create([
                'paid_by' => $userId,
                'payment_date' => $data['payment_date'],
                'amount' => $amount,
                'method' => $data['method'],
                'reference' => $data['reference'] ?? null,
                'notes' => $data['notes'] ?? null,
            ]);

            $purchase->increment('paid_amount', $amount);

            return $purchase->fresh('payments');
        });
    }

    /**
     * @return array<int, array{product_id: int, qty: int, purchase_price: float, discount_amount: float, subtotal: float}>
     */
    private function resolveItems(array $items): array
    {
        if (count($items) === 0) {
            throw ValidationException::withMessages(['items' => 'Minimal satu barang.']);
        }

        $resolved = [];
        $seen = [];

        foreach ($items as $item) {
            $productId = (int) ($item['product_id'] ?? 0);
            $qty = (int) ($item['qty'] ?? 0);
            $price = (float) ($item['purchase_price'] ?? 0);
            $discount = (float) ($item['discount_amount'] ?? 0);

            if (isset($seen[$productId])) {
                throw ValidationException::withMessages(['items' => 'Satu produk hanya boleh sekali per PO.']);
            }

            $seen[$productId] = true;

            $product = Product::active()->find($productId);

            if (! $product) {
                throw ValidationException::withMessages(['items' => 'Produk tidak ditemukan atau tidak aktif.']);
            }

            if ($qty < 1) {
                throw ValidationException::withMessages(['items' => 'Jumlah tiap barang minimal 1.']);
            }

            if ($price < 0) {
                throw ValidationException::withMessages(['items' => 'Harga beli tidak boleh negatif.']);
            }

            if ($discount < 0 || $discount > $price * $qty) {
                throw ValidationException::withMessages(['items' => 'Diskon tiap barang tidak boleh melebihi harga barang itu.']);
            }

            $resolved[] = [
                'product_id' => $product->id,
                'qty' => $qty,
                'purchase_price' => $price,
                'discount_amount' => $discount,
                'subtotal' => round($price * $qty - $discount, 2),
            ];
        }

        return $resolved;
    }

    /**
     * @return array<int, array{item: \App\Models\PurchaseItem, qty: int}>
     */
    private function resolveReceiptLines(Purchase $purchase, array $receipts): array
    {
        if (count($receipts) === 0) {
            throw ValidationException::withMessages(['items' => 'Minimal satu barang diterima.']);
        }

        $lines = [];
        $seen = [];

        foreach ($receipts as $receipt) {
            $itemId = (int) ($receipt['purchase_item_id'] ?? 0);
            $qty = (int) ($receipt['qty'] ?? 0);

            if (isset($seen[$itemId])) {
                throw ValidationException::withMessages(['items' => 'Satu baris PO hanya boleh sekali per penerimaan.']);
            }

            $seen[$itemId] = true;

            $item = $purchase->items()->where('id', $itemId)->first();

            if (! $item) {
                throw ValidationException::withMessages(['items' => 'Baris PO tidak ditemukan.']);
            }

            if ($qty < 1) {
                throw ValidationException::withMessages(['items' => 'Jumlah diterima minimal 1.']);
            }

            if ($qty > $item->remainingQty()) {
                throw ValidationException::withMessages(['items' => 'Jumlah diterima melebihi sisa pesanan '.$item->product->name.' ('.$item->remainingQty().').']);
            }

            $lines[] = ['item' => $item, 'qty' => $qty];
        }

        return $lines;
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
