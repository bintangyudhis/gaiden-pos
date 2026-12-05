<?php

namespace App\Services;

use App\Models\Sale;
use App\Models\SaleItem;
use Illuminate\Database\Eloquent\Builder;

/**
 * Laporan penjualan dan laba.
 *
 * Rumus yang dipakai (didokumentasikan juga di README):
 * - omzet = jumlah grand_total transaksi selesai.
 * - pendapatan bersih = subtotal - diskon (sebelum PPN).
 * - HPP = jumlah cost x qty tiap barang, cost diambil dari harga beli
 *   produk saat transaksi (kolom sale_items.cost).
 * - laba kotor = pendapatan bersih - HPP.
 * - margin = laba kotor / pendapatan bersih x 100%.
 *
 * Semua laporan hanya menghitung transaksi berstatus completed dan
 * memakai completed_at sebagai tanggal transaksi.
 */
class ReportService
{
    /**
     * Query dasar penjualan selesai dalam rentang tanggal.
     * Filter: dari, sampai (Y-m-d), outlet_id, user_id (kasir).
     */
    public function baseQuery(array $filters): Builder
    {
        $dari = $filters['dari'] ?? now()->startOfMonth()->toDateString();
        $sampai = $filters['sampai'] ?? now()->toDateString();

        return Sale::completed()
            ->whereDate('completed_at', '>=', $dari)
            ->whereDate('completed_at', '<=', $sampai)
            ->when($filters['outlet_id'] ?? null, fn ($q, $id) => $q->where('outlet_id', $id))
            ->when($filters['user_id'] ?? null, fn ($q, $id) => $q->where('user_id', $id));
    }

    /**
     * Query dasar barang terjual dari penjualan yang masuk filter.
     */
    public function itemsQuery(array $filters): Builder
    {
        $sales = $this->baseQuery($filters)->select('sales.id');

        return SaleItem::query()->whereIn('sale_id', $sales);
    }

    /**
     * Ringkasan utama: omzet, transaksi, rata-rata, diskon, PPN, HPP, laba.
     */
    public function summary(array $filters): array
    {
        $query = $this->baseQuery($filters);

        $transaksi = (clone $query)->count();
        $omzet = (float) (clone $query)->sum('grand_total');
        $diskon = (float) (clone $query)->sum('discount_total');
        $ppn = (float) (clone $query)->sum('tax_total');
        $subtotal = (float) (clone $query)->sum('subtotal');

        $pendapatanBersih = round($subtotal - $diskon, 2);
        $hpp = (float) ($this->itemsQuery($filters)
            ->selectRaw('COALESCE(SUM(cost * qty), 0) as total')
            ->value('total') ?? 0);
        $itemTerjual = (int) $this->itemsQuery($filters)->sum('qty');
        $labaKotor = round($pendapatanBersih - $hpp, 2);

        return [
            'transaksi' => $transaksi,
            'omzet' => $omzet,
            'rata_rata_transaksi' => $transaksi > 0 ? round($omzet / $transaksi, 2) : 0.0,
            'diskon_total' => $diskon,
            'ppn_total' => $ppn,
            'pendapatan_bersih' => $pendapatanBersih,
            'hpp' => $hpp,
            'item_terjual' => $itemTerjual,
            'laba_kotor' => $labaKotor,
            'margin_persen' => $pendapatanBersih > 0 ? round($labaKotor / $pendapatanBersih * 100, 2) : 0.0,
        ];
    }

    /**
     * Penjualan per hari: transaksi, omzet, HPP, laba kotor.
     */
    public function byDay(array $filters): array
    {
        $rows = $this->baseQuery($filters)
            ->selectRaw('DATE(completed_at) as tanggal, COUNT(*) as transaksi, SUM(grand_total) as omzet, SUM(subtotal - discount_total) as pendapatan_bersih')
            ->groupByRaw('DATE(completed_at)')
            ->orderBy('tanggal')
            ->get();

        $hppPerDay = $this->itemsQuery($filters)
            ->join('sales', 'sales.id', '=', 'sale_items.sale_id')
            ->selectRaw('DATE(sales.completed_at) as tanggal, COALESCE(SUM(sale_items.cost * sale_items.qty), 0) as hpp')
            ->groupByRaw('DATE(sales.completed_at)')
            ->pluck('hpp', 'tanggal');

        return $rows->map(function ($row) use ($hppPerDay) {
            $pendapatan = (float) $row->pendapatan_bersih;
            $hpp = (float) ($hppPerDay[$row->tanggal] ?? 0);

            return [
                'tanggal' => $row->tanggal,
                'transaksi' => (int) $row->transaksi,
                'omzet' => (float) $row->omzet,
                'pendapatan_bersih' => $pendapatan,
                'hpp' => $hpp,
                'laba_kotor' => round($pendapatan - $hpp, 2),
            ];
        })->all();
    }

    /**
     * Produk terlaris: qty terjual, omzet, HPP, laba per produk.
     */
    public function byProduct(array $filters, int $limit = 10): array
    {
        return $this->itemsQuery($filters)
            ->selectRaw('sale_items.product_id, sale_items.product_name, SUM(sale_items.qty) as qty, SUM(sale_items.subtotal) as omzet, COALESCE(SUM(sale_items.cost * sale_items.qty), 0) as hpp')
            ->groupBy('sale_items.product_id', 'sale_items.product_name')
            ->orderByDesc('qty')
            ->limit($limit)
            ->get()
            ->map(fn ($row) => [
                'product_id' => $row->product_id,
                'product_name' => $row->product_name,
                'qty' => (int) $row->qty,
                'omzet' => (float) $row->omzet,
                'hpp' => (float) $row->hpp,
                'laba_kotor' => round((float) $row->omzet - (float) $row->hpp, 2),
            ])->all();
    }

    /**
     * Penjualan per kategori: qty, omzet, HPP, laba.
     */
    public function byCategory(array $filters): array
    {
        return $this->itemsQuery($filters)
            ->join('products', 'products.id', '=', 'sale_items.product_id')
            ->leftJoin('categories', 'categories.id', '=', 'products.category_id')
            ->selectRaw('COALESCE(categories.name, ?) as kategori, SUM(sale_items.qty) as qty, SUM(sale_items.subtotal) as omzet, COALESCE(SUM(sale_items.cost * sale_items.qty), 0) as hpp', ['Tanpa Kategori'])
            ->groupBy('categories.name')
            ->orderByDesc('omzet')
            ->get()
            ->map(fn ($row) => [
                'kategori' => $row->kategori,
                'qty' => (int) $row->qty,
                'omzet' => (float) $row->omzet,
                'hpp' => (float) $row->hpp,
                'laba_kotor' => round((float) $row->omzet - (float) $row->hpp, 2),
            ])->all();
    }

    /**
     * Penjualan per kasir: transaksi, omzet, rata-rata per transaksi.
     */
    public function byCashier(array $filters): array
    {
        return $this->baseQuery($filters)
            ->join('users', 'users.id', '=', 'sales.user_id')
            ->selectRaw('sales.user_id, users.name as kasir, COUNT(*) as transaksi, SUM(sales.grand_total) as omzet')
            ->groupBy('sales.user_id', 'users.name')
            ->orderByDesc('omzet')
            ->get()
            ->map(fn ($row) => [
                'user_id' => $row->user_id,
                'kasir' => $row->kasir,
                'transaksi' => (int) $row->transaksi,
                'omzet' => (float) $row->omzet,
                'rata_rata_transaksi' => (int) $row->transaksi > 0 ? round((float) $row->omzet / (int) $row->transaksi, 2) : 0.0,
            ])->all();
    }

    /**
     * Penjualan per metode pembayaran: jumlah pakai + total diterima.
     * Kembalian tidak ikut: yang dihitung amount pembayaran, bukan grand total.
     */
    public function byPaymentMethod(array $filters): array
    {
        $saleIds = $this->baseQuery($filters)->select('sales.id');

        return \App\Models\Payment::query()
            ->whereIn('sale_id', $saleIds)
            ->selectRaw('method, COUNT(*) as dipakai, SUM(amount) as total')
            ->groupBy('method')
            ->orderByDesc('total')
            ->get()
            ->map(fn ($row) => [
                'method' => $row->method,
                'dipakai' => (int) $row->dipakai,
                'total' => (float) $row->total,
            ])->all();
    }

    /**
     * Penjualan per outlet: transaksi, omzet, laba kotor.
     */
    public function byOutlet(array $filters): array
    {
        $rows = $this->baseQuery($filters)
            ->join('outlets', 'outlets.id', '=', 'sales.outlet_id')
            ->selectRaw('sales.outlet_id, outlets.name as outlet, COUNT(*) as transaksi, SUM(sales.grand_total) as omzet, SUM(sales.subtotal - sales.discount_total) as pendapatan_bersih')
            ->groupBy('sales.outlet_id', 'outlets.name')
            ->orderByDesc('omzet')
            ->get();

        $hppPerOutlet = $this->itemsQuery($filters)
            ->join('sales', 'sales.id', '=', 'sale_items.sale_id')
            ->selectRaw('sales.outlet_id, COALESCE(SUM(sale_items.cost * sale_items.qty), 0) as hpp')
            ->groupBy('sales.outlet_id')
            ->pluck('hpp', 'outlet_id');

        return $rows->map(function ($row) use ($hppPerOutlet) {
            $pendapatan = (float) $row->pendapatan_bersih;
            $hpp = (float) ($hppPerOutlet[$row->outlet_id] ?? 0);

            return [
                'outlet_id' => $row->outlet_id,
                'outlet' => $row->outlet,
                'transaksi' => (int) $row->transaksi,
                'omzet' => (float) $row->omzet,
                'pendapatan_bersih' => $pendapatan,
                'hpp' => $hpp,
                'laba_kotor' => round($pendapatan - $hpp, 2),
            ];
        })->all();
    }

    /**
     * Daftar transaksi selesai dalam filter, untuk tabel detail dan ekspor.
     */
    public function salesList(array $filters)
    {
        return $this->baseQuery($filters)
            ->with(['outlet:id,name', 'customer:id,name', 'user:id,name', 'items'])
            ->orderByDesc('completed_at')
            ->paginate(15)
            ->withQueryString();
    }
}
