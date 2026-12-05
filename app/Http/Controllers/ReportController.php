<?php

namespace App\Http\Controllers;

use App\Models\Outlet;
use App\Models\User;
use App\Services\ReportService;
use App\Support\SimpleXlsx;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Illuminate\Http\StreamedResponse;
use Inertia\Inertia;
use Inertia\Response;

class ReportController extends Controller
{
    public function __construct(private ReportService $reports) {}

    public function index(Request $request): Response
    {
        $filters = $this->validatedFilters($request);

        return Inertia::render('Laporan/Index', [
            'filters' => $filters,
            'summary' => $this->reports->summary($filters),
            'per_hari' => $this->reports->byDay($filters),
            'per_produk' => $this->reports->byProduct($filters),
            'per_kategori' => $this->reports->byCategory($filters),
            'per_kasir' => $this->reports->byCashier($filters),
            'per_metode_bayar' => $this->reports->byPaymentMethod($filters),
            'per_outlet' => $this->reports->byOutlet($filters),
            'sales' => $this->reports->salesList($filters),
            'outlets' => Outlet::orderBy('name')->get(['id', 'name']),
            'cashiers' => User::role(['owner', 'admin', 'kasir'])
                ->orderBy('name')->get(['id', 'name']),
        ]);
    }

    /**
     * Ekspor laporan sebagai CSV (dibuka langsung di Excel/LibreOffice)
     * atau XLSX asli (format=xlsx, tanpa dependensi luar).
     * Jenis: penjualan (per baris barang), produk (ringkasan per produk),
     * harian (ringkasan per hari).
     */
    public function export(Request $request): StreamedResponse|HttpResponse
    {
        $filters = $this->validatedFilters($request);
        $params = $request->validate([
            'jenis' => ['nullable', 'in:penjualan,produk,harian'],
            'format' => ['nullable', 'in:csv,xlsx'],
        ]);
        $jenis = $params['jenis'] ?? 'penjualan';
        $format = $params['format'] ?? 'csv';

        if ($format === 'xlsx') {
            [$headers, $rows] = $this->exportRows($filters, $jenis);
            $filename = 'laporan-'.$jenis.'-'.$filters['dari'].'-'.$filters['sampai'].'.xlsx';

            return response(
                SimpleXlsx::build([$headers, ...$rows], 'Laporan '.ucfirst($jenis)),
                200,
                [
                    'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                    'Content-Disposition' => 'attachment; filename="'.$filename.'"',
                ]
            );
        }

        $filename = 'laporan-'.$jenis.'-'.$filters['dari'].'-'.$filters['sampai'].'.csv';

        return response()->streamDownload(function () use ($filters, $jenis) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");

            if ($jenis === 'produk') {
                fputcsv($out, ['Produk', 'Qty Terjual', 'Omzet', 'HPP', 'Laba Kotor']);
                foreach ($this->reports->byProduct($filters, 1000) as $row) {
                    fputcsv($out, [$row['product_name'], $row['qty'], $row['omzet'], $row['hpp'], $row['laba_kotor']]);
                }
            } elseif ($jenis === 'harian') {
                fputcsv($out, ['Tanggal', 'Transaksi', 'Omzet', 'Pendapatan Bersih', 'HPP', 'Laba Kotor']);
                foreach ($this->reports->byDay($filters) as $row) {
                    fputcsv($out, [$row['tanggal'], $row['transaksi'], $row['omzet'], $row['pendapatan_bersih'], $row['hpp'], $row['laba_kotor']]);
                }
            } else {
                fputcsv($out, ['Tanggal', 'Invoice', 'Outlet', 'Kasir', 'Pelanggan', 'Barang', 'Qty', 'Harga', 'Diskon', 'Subtotal', 'HPP', 'Laba', 'PPN', 'Grand Total']);
                $this->reports->baseQuery($filters)
                    ->with(['outlet:id,name', 'customer:id,name', 'user:id,name', 'items'])
                    ->orderBy('completed_at')
                    ->chunk(200, function ($sales) use ($out) {
                        foreach ($sales as $sale) {
                            foreach ($sale->items as $item) {
                                $hpp = (float) $item->cost * (int) $item->qty;
                                fputcsv($out, [
                                    $sale->completed_at?->format('Y-m-d H:i'),
                                    $sale->invoice_number,
                                    $sale->outlet?->name,
                                    $sale->user?->name,
                                    $sale->customer?->name,
                                    $item->product_name,
                                    $item->qty,
                                    $item->price,
                                    $item->discount,
                                    $item->subtotal,
                                    $hpp,
                                    round((float) $item->subtotal - $hpp, 2),
                                    $sale->tax_total,
                                    $sale->grand_total,
                                ]);
                            }
                        }
                    });
            }

            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /**
     * Baris ekspor untuk format xlsx: [header, baris-baris].
     * Detail penjualan dibatasi 5.000 baris barang supaya berkas tetap
     * ringan; untuk rentang lebih besar, persempit tanggal atau pakai CSV.
     */
    private function exportRows(array $filters, string $jenis): array
    {
        if ($jenis === 'produk') {
            $headers = ['Produk', 'Qty Terjual', 'Omzet', 'HPP', 'Laba Kotor'];
            $rows = array_map(fn ($r) => [$r['product_name'], $r['qty'], $r['omzet'], $r['hpp'], $r['laba_kotor']], $this->reports->byProduct($filters, 1000));

            return [$headers, $rows];
        }

        if ($jenis === 'harian') {
            $headers = ['Tanggal', 'Transaksi', 'Omzet', 'Pendapatan Bersih', 'HPP', 'Laba Kotor'];
            $rows = array_map(fn ($r) => [$r['tanggal'], $r['transaksi'], $r['omzet'], $r['pendapatan_bersih'], $r['hpp'], $r['laba_kotor']], $this->reports->byDay($filters));

            return [$headers, $rows];
        }

        $headers = ['Tanggal', 'Invoice', 'Outlet', 'Kasir', 'Pelanggan', 'Barang', 'Qty', 'Harga', 'Diskon', 'Subtotal', 'HPP', 'Laba', 'PPN', 'Grand Total'];
        $rows = [];
        $this->reports->baseQuery($filters)
            ->with(['outlet:id,name', 'customer:id,name', 'user:id,name', 'items'])
            ->orderBy('completed_at')
            ->chunk(200, function ($sales) use (&$rows) {
                foreach ($sales as $sale) {
                    foreach ($sale->items as $item) {
                        $hpp = (float) $item->cost * (int) $item->qty;
                        $rows[] = [
                            $sale->completed_at?->format('Y-m-d H:i'),
                            $sale->invoice_number,
                            $sale->outlet?->name,
                            $sale->user?->name,
                            $sale->customer?->name,
                            $item->product_name,
                            $item->qty,
                            (float) $item->price,
                            (float) $item->discount,
                            (float) $item->subtotal,
                            $hpp,
                            round((float) $item->subtotal - $hpp, 2),
                            (float) $sale->tax_total,
                            (float) $sale->grand_total,
                        ];
                        if (count($rows) >= 5000) {
                            return false;
                        }
                    }
                }
            });

        return [$headers, $rows];
    }

    /**
     * Filter laporan, divalidasi di batas request sebelum dipakai query.
     * Bawaan: dari awal bulan ini sampai hari ini.
     */
    public function validatedFilters(Request $request): array
    {
        $data = $request->validate([
            'dari' => ['nullable', 'date_format:Y-m-d'],
            'sampai' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:dari'],
            'outlet_id' => ['nullable', 'integer', 'exists:outlets,id'],
            'user_id' => ['nullable', 'integer', 'exists:users,id'],
        ]);

        return [
            'dari' => $data['dari'] ?? now()->startOfMonth()->toDateString(),
            'sampai' => $data['sampai'] ?? now()->toDateString(),
            'outlet_id' => $data['outlet_id'] ?? null,
            'user_id' => $data['user_id'] ?? null,
        ];
    }
}
