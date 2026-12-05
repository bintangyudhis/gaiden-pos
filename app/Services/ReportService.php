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
            'rata_rata_transaksi' => $transaksi > 0 ? round($omzet / $transaksi, 2) : 0,
            'diskon_total' => $diskon,
            'ppn_total' => $ppn,
            'pendapatan_bersih' => $pendapatanBersih,
            'hpp' => $hpp,
            'item_terjual' => $itemTerjual,
            'laba_kotor' => $labaKotor,
            'margin_persen' => $pendapatanBersih > 0 ? round($labaKotor / $pendapatanBersih * 100, 2) : 0,
        ];
    }
}
