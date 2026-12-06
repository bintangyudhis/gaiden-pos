<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\Customer;
use App\Models\Outlet;
use App\Models\Product;
use App\Models\Promo;
use App\Models\Sale;
use App\Models\Shift;
use App\Models\StockMovement;
use App\Models\User;
use App\Models\Warehouse;
use App\Support\ActivityLogger;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SaleService
{
    public function __construct(
        private StockService $stock,
        private PromoService $promos,
        private LoyaltyService $loyalty,
    ) {}
    /**
     * Hitung total keranjang: subtotal, diskon global, diskon promo,
     * penukaran poin, PPN 11%, grand total.
     * Urutan potong: diskon global, lalu promo, lalu tukar poin; PPN
     * dihitung dari sisa setelah semua potongan.
     *
     * @param  array<int, array{price: float, qty: int, discount?: float}>  $items
     * @return array{subtotal: float, discount_total: float, tax_total: float, grand_total: float}
     */
    public function calculate(array $items, float $globalDiscountPercent = 0, string $taxMode = 'exclusive', bool $taxEnabled = true, float $promoDiscount = 0, float $pointsValue = 0): array
    {
        $subtotal = 0;

        foreach ($items as $item) {
            $price = (float) $item['price'];
            $qty = (int) $item['qty'];
            $discount = (float) ($item['discount'] ?? 0);

            if ($qty < 1) {
                throw ValidationException::withMessages(['items' => 'Jumlah tiap barang minimal 1.']);
            }

            if ($discount < 0 || $discount >= $price) {
                throw ValidationException::withMessages(['items' => 'Diskon per barang harus di bawah harga jual.']);
            }

            $subtotal += ($price - $discount) * $qty;
        }

        $subtotal = round($subtotal, 2);

        if ($globalDiscountPercent < 0 || $globalDiscountPercent > 100) {
            throw ValidationException::withMessages(['global_discount_percent' => 'Diskon global harus 0 sampai 100 persen.']);
        }

        $discountTotal = round($subtotal * $globalDiscountPercent / 100, 2);
        $taxable = round($subtotal - $discountTotal, 2);

        if ($promoDiscount < 0 || $pointsValue < 0) {
            throw ValidationException::withMessages(['discount' => 'Potongan promo dan tukar poin tidak boleh negatif.']);
        }

        if ($promoDiscount + $pointsValue > $taxable) {
            throw ValidationException::withMessages(['discount' => 'Total potongan promo dan tukar poin melebihi jumlah belanja.']);
        }

        $promoDiscount = round($promoDiscount, 2);
        $pointsValue = round($pointsValue, 2);
        $discountTotal = round($discountTotal + $promoDiscount + $pointsValue, 2);
        $taxable = round($taxable - $promoDiscount - $pointsValue, 2);

        $taxTotal = 0.0;

        if ($taxEnabled) {
            if ($taxMode === 'inclusive') {
                $taxTotal = round($taxable * Sale::TAX_RATE / (1 + Sale::TAX_RATE), 2);
            } elseif ($taxMode === 'exclusive') {
                $taxTotal = round($taxable * Sale::TAX_RATE, 2);
            } else {
                throw ValidationException::withMessages(['tax_mode' => 'Mode PPN tidak dikenal.']);
            }
        }

        $grandTotal = $taxMode === 'inclusive' || ! $taxEnabled
            ? $taxable
            : round($taxable + $taxTotal, 2);

        return [
            'subtotal' => $subtotal,
            'discount_total' => $discountTotal,
            'tax_total' => $taxTotal,
            'grand_total' => $grandTotal,
        ];
    }

    /**
     * Buat transaksi baru dari keranjang dan selesaikan pembayarannya.
     * Stok berkurang di dalam satu transaksi database.
     *
     * @param  array{outlet_id: int, customer_id?: int|null, items: array, payments: array, global_discount_percent?: float, tax_mode?: string, tax_enabled?: bool, notes?: string|null, promo_code?: string|null, points_redeemed?: int}  $data
     */
    public function checkout(int $userId, array $data): Sale
    {
        $this->requireOpenShift($userId, (int) $data['outlet_id']);

        $sale = DB::transaction(function () use ($userId, $data) {
            $outlet = Outlet::findOrFail($data['outlet_id']);

            $customer = isset($data['customer_id'])
                ? Customer::lockForUpdate()->findOrFail($data['customer_id'])
                : null;

            $items = $this->resolvePrices($data['items'], true);

            $baseTotals = $this->calculate(
                $items,
                (float) ($data['global_discount_percent'] ?? 0),
                $data['tax_mode'] ?? 'exclusive',
                (bool) ($data['tax_enabled'] ?? true),
            );

            $taxableBase = round($baseTotals['subtotal'] - ($baseTotals['discount_total']), 2);

            $promo = null;
            $promoDiscount = 0.0;

            if (! empty($data['promo_code'])) {
                $promo = $this->promos->validateCode($data['promo_code'], $taxableBase, $customer);
                $promoDiscount = $this->promos->calculateDiscount($promo, $taxableBase);
            }

            $pointsRedeemed = 0;
            $pointsValue = 0.0;

            if (! empty($data['points_redeemed'])) {
                if (! $customer) {
                    throw ValidationException::withMessages(['points_redeemed' => 'Pilih pelanggan member untuk menukar poin.']);
                }

                $pointsRedeemed = $this->loyalty->effectiveRedeemPoints(
                    $customer,
                    (int) $data['points_redeemed'],
                    round($taxableBase - $promoDiscount, 2),
                );
                $pointsValue = $this->loyalty->redeemValue($pointsRedeemed);
            }

            $totals = $this->calculate(
                $items,
                (float) ($data['global_discount_percent'] ?? 0),
                $data['tax_mode'] ?? 'exclusive',
                (bool) ($data['tax_enabled'] ?? true),
                $promoDiscount,
                $pointsValue,
            );

            $payments = $this->validatePayments($data['payments'], $totals['grand_total']);

            $pointsEarned = $this->loyalty->earnedPoints($customer, $totals['grand_total']);

            $sale = Sale::create([
                'outlet_id' => $outlet->id,
                'user_id' => $userId,
                'customer_id' => $data['customer_id'] ?? null,
                'invoice_number' => $this->generateInvoiceNumber($outlet),
                'status' => Sale::STATUS_COMPLETED,
                'subtotal' => $totals['subtotal'],
                'discount_total' => $totals['discount_total'],
                'global_discount_percent' => (float) ($data['global_discount_percent'] ?? 0),
                'promo_id' => $promo?->id,
                'promo_code' => $promo?->code,
                'promo_discount' => $promoDiscount,
                'points_redeemed' => $pointsRedeemed,
                'points_earned' => $pointsEarned,
                'tax_total' => $totals['tax_total'],
                'tax_mode' => $data['tax_mode'] ?? 'exclusive',
                'tax_enabled' => (bool) ($data['tax_enabled'] ?? true),
                'grand_total' => $totals['grand_total'],
                'paid_total' => $payments['paid_total'],
                'change_total' => $payments['change_total'],
                'notes' => $data['notes'] ?? null,
                'completed_at' => now(),
            ]);

            $this->storeItemsAndDeductStock($sale, $items);
            $this->storePayments($sale, $data['payments']);

            if ($promo) {
                $this->promos->markUsed($promo);
            }

            if ($customer && $pointsRedeemed > 0) {
                $this->loyalty->redeemPoints($customer, $sale, $pointsRedeemed);
            }

            if ($customer && $pointsEarned > 0) {
                $this->loyalty->awardEarnedPoints($customer, $sale, $pointsEarned);
            }

            return $sale->fresh(['items', 'payments']);
        });

        ActivityLogger::log(
            User::find($userId),
            ActivityLog::ACTION_PENJUALAN_DIBUAT,
            'Transaksi '.$sale->invoice_number.' selesai, total Rp'.number_format((float) $sale->grand_total, 0, ',', '.').'.',
            $sale,
            ['grand_total' => (float) $sale->grand_total],
        );

        return $sale;
    }

    /**
     * Simpan keranjang sebagai transaksi ditahan. Stok belum berkurang.
     */
    public function hold(int $userId, array $data): Sale
    {
        $this->requireOpenShift($userId, (int) $data['outlet_id']);

        return DB::transaction(function () use ($userId, $data) {
            $outlet = Outlet::findOrFail($data['outlet_id']);

            $items = $this->resolvePrices($data['items'], false);

            $totals = $this->calculate(
                $items,
                (float) ($data['global_discount_percent'] ?? 0),
                $data['tax_mode'] ?? 'exclusive',
                (bool) ($data['tax_enabled'] ?? true),
            );

            $sale = Sale::create([
                'outlet_id' => $outlet->id,
                'user_id' => $userId,
                'customer_id' => $data['customer_id'] ?? null,
                'invoice_number' => $this->generateInvoiceNumber($outlet),
                'status' => Sale::STATUS_HELD,
                'subtotal' => $totals['subtotal'],
                'discount_total' => $totals['discount_total'],
                'global_discount_percent' => (float) ($data['global_discount_percent'] ?? 0),
                'tax_total' => $totals['tax_total'],
                'tax_mode' => $data['tax_mode'] ?? 'exclusive',
                'tax_enabled' => (bool) ($data['tax_enabled'] ?? true),
                'grand_total' => $totals['grand_total'],
                'held_label' => $data['held_label'] ?? null,
                'notes' => $data['notes'] ?? null,
            ]);

            foreach ($items as $item) {
                $product = Product::findOrFail($item['product_id']);

                $sale->items()->create([
                    'product_id' => $product->id,
                    'product_name' => $product->name,
                    'price' => $product->selling_price,
                    'discount' => (float) ($item['discount'] ?? 0),
                    'cost' => $product->purchase_price,
                    'qty' => (int) $item['qty'],
                    'subtotal' => round(((float) $product->selling_price - (float) ($item['discount'] ?? 0)) * (int) $item['qty'], 2),
                ]);
            }

            return $sale->fresh(['items']);
        });
    }

    /**
     * Selesaikan transaksi yang ditahan: validasi stok ulang, kurangi stok,
     * catat pembayaran.
     */
    public function completeHeld(int $userId, Sale $sale, array $payments): Sale
    {
        if (! $sale->isHeld()) {
            throw ValidationException::withMessages(['sale' => 'Hanya transaksi ditahan yang bisa diselesaikan.']);
        }

        $this->requireOpenShift($userId, (int) $sale->outlet_id);

        $completed = DB::transaction(function () use ($sale, $payments) {
            $sale->load('items');
            $paid = $this->validatePayments($payments, (float) $sale->grand_total);

            foreach ($sale->items as $item) {
                $this->deductStock($sale->outlet_id, $item->product_id, $item->qty, $sale);
            }

            $sale->update([
                'status' => Sale::STATUS_COMPLETED,
                'paid_total' => $paid['paid_total'],
                'change_total' => $paid['change_total'],
                'completed_at' => now(),
            ]);

            $this->storePayments($sale, $payments);

            return $sale->fresh(['items', 'payments']);
        });

        ActivityLogger::log(
            User::find($userId),
            ActivityLog::ACTION_PENJUALAN_DIBUAT,
            'Transaksi ditahan '.$completed->invoice_number.' diselesaikan, total Rp'.number_format((float) $completed->grand_total, 0, ',', '.').'.',
            $completed,
            ['grand_total' => (float) $completed->grand_total],
        );

        return $completed;
    }

    /**
     * Batalkan transaksi selesai: stok dikembalikan, status jadi voided.
     */
    public function void(int $userId, Sale $sale, ?string $reason): Sale
    {
        if (! $sale->isCompleted()) {
            throw ValidationException::withMessages(['sale' => 'Hanya transaksi selesai yang bisa dibatalkan.']);
        }

        $voided = DB::transaction(function () use ($sale, $reason) {
            $sale->load('items');

            foreach ($sale->items as $item) {
                $this->restoreStock($sale->outlet_id, $item->product_id, $item->qty, $sale);
            }

            if ($sale->customer_id) {
                $customer = Customer::lockForUpdate()->findOrFail($sale->customer_id);
                $this->loyalty->reverseForVoid($customer, $sale);
            }

            if ($sale->promo_id) {
                $this->promos->refundUsage(Promo::findOrFail($sale->promo_id));
            }

            $sale->update([
                'status' => Sale::STATUS_VOIDED,
                'void_reason' => $reason,
                'voided_at' => now(),
            ]);

            return $sale->fresh(['items', 'payments']);
        });

        ActivityLogger::log(
            User::find($userId),
            ActivityLog::ACTION_PENJUALAN_DIBATALKAN,
            'Transaksi '.$voided->invoice_number.' dibatalkan'.($reason ? ': '.$reason : '.'),
            $voided,
            ['grand_total' => (float) $voided->grand_total, 'void_reason' => $reason],
        );

        return $voided;
    }

    /**
     * Transaksi kasir hanya boleh jalan saat kasir punya shift terbuka
     * di outlet itu. Pemilik dikecualikan supaya bisa koreksi tanpa
     * membuka shift. Aturan ini berlaku untuk web dan API karena
     * dijaga di service, bukan di controller.
     */
    private function requireOpenShift(int $userId, int $outletId): void
    {
        $user = User::findOrFail($userId);

        if ($user->hasRole('owner')) {
            return;
        }

        $open = Shift::open()
            ->where('user_id', $user->id)
            ->where('outlet_id', $outletId)
            ->exists();

        if (! $open) {
            throw ValidationException::withMessages([
                'shift' => 'Buka shift kasir dulu di outlet ini sebelum bertransaksi.',
            ]);
        }
    }

    /**
     * Isi harga jual tiap baris dari produk di database. Harga dari klien
     * tidak pernah dipercaya: yang dipakai selalu harga di server.
     *
     * @return array<int, array{product_id: int, qty: int, discount: float, price: float}>
     */
    private function resolvePrices(array $items, bool $lock): array
    {
        $resolved = [];

        foreach ($items as $item) {
            $query = Product::query();

            if ($lock) {
                $query->lockForUpdate();
            }

            $product = $query->findOrFail($item['product_id']);

            if ($lock && $product->stock < (int) $item['qty']) {
                throw ValidationException::withMessages(['items' => 'Stok '.$product->name.' tidak cukup (tersisa '.$product->stock.').']);
            }

            $resolved[] = [
                'product_id' => $product->id,
                'qty' => (int) $item['qty'],
                'discount' => (float) ($item['discount'] ?? 0),
                'price' => (float) $product->selling_price,
            ];
        }

        return $resolved;
    }

    /**
     * @param  array<int, array{method: string, amount: float, reference?: string|null}>  $payments
     * @return array{paid_total: float, change_total: float}
     */
    private function validatePayments(array $payments, float $grandTotal): array
    {
        if (count($payments) === 0) {
            throw ValidationException::withMessages(['payments' => 'Minimal satu pembayaran.']);
        }

        $paidTotal = 0;
        $hasCash = false;

        foreach ($payments as $payment) {
            if (! in_array($payment['method'], Sale::PAYMENT_METHODS, true)) {
                throw ValidationException::withMessages(['payments' => 'Metode pembayaran tidak dikenal.']);
            }

            if ((float) $payment['amount'] <= 0) {
                throw ValidationException::withMessages(['payments' => 'Jumlah pembayaran harus lebih dari 0.']);
            }

            if ($payment['method'] === 'tunai') {
                $hasCash = true;
            }

            $paidTotal += (float) $payment['amount'];
        }

        $paidTotal = round($paidTotal, 2);

        if ($paidTotal < $grandTotal) {
            throw ValidationException::withMessages(['payments' => 'Pembayaran kurang Rp'.number_format($grandTotal - $paidTotal, 0, ',', '.').'.']);
        }

        if (! $hasCash && $paidTotal > $grandTotal) {
            throw ValidationException::withMessages(['payments' => 'Pembayaran non-tunai harus pas dengan total.']);
        }

        return [
            'paid_total' => $paidTotal,
            'change_total' => round($paidTotal - $grandTotal, 2),
        ];
    }

    private function storeItemsAndDeductStock(Sale $sale, array $items): void
    {
        foreach ($items as $item) {
            $product = Product::lockForUpdate()->findOrFail($item['product_id']);

            if ($product->stock < (int) $item['qty']) {
                throw ValidationException::withMessages(['items' => 'Stok '.$product->name.' tidak cukup (tersisa '.$product->stock.').']);
            }

            $sale->items()->create([
                'product_id' => $product->id,
                'product_name' => $product->name,
                'price' => $product->selling_price,
                'discount' => (float) ($item['discount'] ?? 0),
                'cost' => $product->purchase_price,
                'qty' => (int) $item['qty'],
                'subtotal' => round(((float) $product->selling_price - (float) ($item['discount'] ?? 0)) * (int) $item['qty'], 2),
            ]);

            $this->deductStock($sale->outlet_id, $product->id, (int) $item['qty'], $sale);
        }
    }

    private function storePayments(Sale $sale, array $payments): void
    {
        foreach ($payments as $payment) {
            $sale->payments()->create([
                'method' => $payment['method'],
                'amount' => (float) $payment['amount'],
                'reference' => $payment['reference'] ?? null,
            ]);
        }
    }

    private function deductStock(int $outletId, int $productId, int $qty, ?Sale $sale = null): void
    {
        $product = Product::lockForUpdate()->findOrFail($productId);

        if ($product->stock < $qty) {
            throw ValidationException::withMessages(['items' => 'Stok '.$product->name.' tidak cukup (tersisa '.$product->stock.').']);
        }

        $warehouse = Outlet::find($outletId)?->warehouses()->orderBy('id')->first();
        $pivotBefore = $this->lockedPivotStock($productId, $warehouse?->id);

        $product->decrement('stock', $qty);

        if ($warehouse && $pivotBefore !== null) {
            DB::table('product_warehouse')
                ->where('product_id', $productId)
                ->where('warehouse_id', $warehouse->id)
                ->update(['stock' => max($pivotBefore - $qty, 0), 'updated_at' => now()]);
        }

        if ($sale && $warehouse) {
            $this->stock->recordMovement(
                $sale->user_id,
                $product,
                $warehouse,
                -$qty,
                StockMovement::TYPE_SALE,
                'sale',
                $sale->id,
                'Penjualan '.$sale->invoice_number,
                $pivotBefore,
                max(($pivotBefore ?? 0) - $qty, 0),
            );
        }
    }

    private function restoreStock(int $outletId, int $productId, int $qty, ?Sale $sale = null): void
    {
        $product = Product::lockForUpdate()->findOrFail($productId);

        $warehouse = Outlet::find($outletId)?->warehouses()->orderBy('id')->first();
        $pivotBefore = $this->lockedPivotStock($productId, $warehouse?->id);

        $product->increment('stock', $qty);

        if ($warehouse && $pivotBefore !== null) {
            DB::table('product_warehouse')
                ->where('product_id', $productId)
                ->where('warehouse_id', $warehouse->id)
                ->update(['stock' => $pivotBefore + $qty, 'updated_at' => now()]);
        }

        if ($sale && $warehouse) {
            $this->stock->recordMovement(
                $sale->user_id,
                $product,
                $warehouse,
                $qty,
                StockMovement::TYPE_SALE_VOID,
                'sale',
                $sale->id,
                'Batal penjualan '.$sale->invoice_number,
                $pivotBefore,
                ($pivotBefore ?? 0) + $qty,
            );
        }
    }

    /**
     * Stok pivot produk di satu gudang, dibaca dengan kunci baris.
     * null bila produk belum dialokasikan ke gudang itu.
     */
    private function lockedPivotStock(int $productId, ?int $warehouseId): ?int
    {
        if ($warehouseId === null) {
            return null;
        }

        $row = DB::table('product_warehouse')
            ->where('product_id', $productId)
            ->where('warehouse_id', $warehouseId)
            ->lockForUpdate()
            ->first();

        return $row ? (int) $row->stock : null;
    }

    private function generateInvoiceNumber(Outlet $outlet): string
    {
        $date = now()->format('Ymd');
        $prefix = 'INV-'.$outlet->code.'-'.$date.'-';

        for ($attempt = 0; $attempt < 10; $attempt++) {
            $sequence = Sale::where('outlet_id', $outlet->id)
                ->where('invoice_number', 'like', $prefix.'%')
                ->count() + 1;

            $number = $prefix.str_pad((string) $sequence, 4, '0', STR_PAD_LEFT);

            if (! Sale::where('invoice_number', $number)->exists()) {
                return $number;
            }
        }

        throw ValidationException::withMessages(['invoice' => 'Gagal membuat nomor struk, coba lagi.']);
    }
}
