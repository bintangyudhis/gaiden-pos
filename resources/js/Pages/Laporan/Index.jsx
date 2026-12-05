import Pagination from '@/Components/Pagination';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { formatRupiah } from '@/utils/format';
import { Head, Link, router } from '@inertiajs/react';
import { useState } from 'react';

const inputClass =
    'min-h-[44px] rounded-md border-slate-300 shadow-sm focus:border-[#DC2626] focus:ring-[#DC2626] text-[#0F172A] text-sm';

function SummaryCard({ label, value, accent }) {
    return (
        <div className="rounded-md border border-slate-200 bg-white p-5 shadow-sm">
            <p className="text-sm text-slate-600">{label}</p>
            <p className={`mt-1 text-2xl font-bold ${accent ? 'text-[#DC2626]' : 'text-[#0F172A]'}`}>
                {value}
            </p>
        </div>
    );
}

function SectionTable({ title, headers, rows, emptyText }) {
    return (
        <div className="rounded-md border border-slate-200 bg-white shadow-sm">
            <h3 className="border-b border-slate-200 px-5 py-3 text-base font-semibold text-[#0F172A]">
                {title}
            </h3>
            {rows.length === 0 ? (
                <p className="px-5 py-4 text-sm text-slate-500">{emptyText}</p>
            ) : (
                <div className="overflow-x-auto">
                    <table className="w-full text-left text-sm">
                        <thead>
                            <tr className="border-b border-slate-200 text-xs uppercase text-slate-500">
                                {headers.map((h) => (
                                    <th key={h} className="px-5 py-3 font-medium">
                                        {h}
                                    </th>
                                ))}
                            </tr>
                        </thead>
                        <tbody>
                            {rows.map((row, i) => (
                                <tr key={i} className="border-b border-slate-100 last:border-0">
                                    {row.map((cell, j) => (
                                        <td
                                            key={j}
                                            className={`px-5 py-3 ${j === 0 ? 'font-medium text-[#0F172A]' : 'text-slate-700'}`}
                                        >
                                            {cell}
                                        </td>
                                    ))}
                                </tr>
                            ))}
                        </tbody>
                    </table>
                </div>
            )}
        </div>
    );
}

export default function LaporanIndex({
    filters,
    summary,
    per_hari,
    per_produk,
    per_kategori,
    per_kasir,
    per_metode_bayar,
    per_outlet,
    sales,
    outlets,
    cashiers,
}) {
    const [dari, setDari] = useState(filters.dari || '');
    const [sampai, setSampai] = useState(filters.sampai || '');
    const [outletId, setOutletId] = useState(filters.outlet_id || '');
    const [userId, setUserId] = useState(filters.user_id || '');

    const applyFilters = (e) => {
        e.preventDefault();
        const params = {};
        if (dari) params.dari = dari;
        if (sampai) params.sampai = sampai;
        if (outletId) params.outlet_id = outletId;
        if (userId) params.user_id = userId;
        router.get(route('laporan.index'), params, { preserveState: true, replace: true });
    };

    const resetFilters = () => {
        setDari('');
        setSampai('');
        setOutletId('');
        setUserId('');
        router.get(route('laporan.index'), {}, { replace: true });
    };

    const exportUrl = (jenis, format) => {
        const params = new URLSearchParams({ jenis, format });
        if (dari) params.set('dari', dari);
        if (sampai) params.set('sampai', sampai);
        if (outletId) params.set('outlet_id', outletId);
        if (userId) params.set('user_id', userId);
        return route('laporan.export') + '?' + params.toString();
    };

    return (
        <AuthenticatedLayout
            header={
                <h2 className="text-xl font-semibold leading-tight text-[#0F172A]">
                    Laporan Penjualan &amp; Laba
                </h2>
            }
        >
            <Head title="Laporan Penjualan & Laba" />

            <div className="mb-6 grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
                <SummaryCard label="Omzet" value={formatRupiah(summary.omzet)} accent />
                <SummaryCard label="Laba kotor" value={formatRupiah(summary.laba_kotor)} accent />
                <SummaryCard label="Margin laba" value={`${summary.margin_persen}%`} />
                <SummaryCard label="Transaksi selesai" value={summary.transaksi} />
                <SummaryCard label="Rata-rata per transaksi" value={formatRupiah(summary.rata_rata_transaksi)} />
                <SummaryCard label="Pendapatan bersih" value={formatRupiah(summary.pendapatan_bersih)} />
                <SummaryCard label="HPP" value={formatRupiah(summary.hpp)} />
                <SummaryCard label="Diskon + PPN" value={`${formatRupiah(summary.diskon_total)} / ${formatRupiah(summary.ppn_total)}`} />
            </div>

            <form
                onSubmit={applyFilters}
                className="mb-5 flex flex-wrap items-end gap-2 rounded-md border border-slate-200 bg-white p-4 shadow-sm"
            >
                <div>
                    <label className="text-xs font-medium text-slate-600" htmlFor="dari">
                        Dari
                    </label>
                    <input
                        id="dari"
                        type="date"
                        value={dari}
                        onChange={(e) => setDari(e.target.value)}
                        className={inputClass + ' mt-1 block'}
                    />
                </div>
                <div>
                    <label className="text-xs font-medium text-slate-600" htmlFor="sampai">
                        Sampai
                    </label>
                    <input
                        id="sampai"
                        type="date"
                        value={sampai}
                        onChange={(e) => setSampai(e.target.value)}
                        className={inputClass + ' mt-1 block'}
                    />
                </div>
                <div>
                    <label className="text-xs font-medium text-slate-600" htmlFor="outlet">
                        Outlet
                    </label>
                    <select
                        id="outlet"
                        value={outletId}
                        onChange={(e) => setOutletId(e.target.value)}
                        className={inputClass + ' mt-1 block'}
                    >
                        <option value="">Semua outlet</option>
                        {outlets.map((outlet) => (
                            <option key={outlet.id} value={outlet.id}>
                                {outlet.name}
                            </option>
                        ))}
                    </select>
                </div>
                <div>
                    <label className="text-xs font-medium text-slate-600" htmlFor="kasir">
                        Kasir
                    </label>
                    <select
                        id="kasir"
                        value={userId}
                        onChange={(e) => setUserId(e.target.value)}
                        className={inputClass + ' mt-1 block'}
                    >
                        <option value="">Semua kasir</option>
                        {cashiers.map((kasir) => (
                            <option key={kasir.id} value={kasir.id}>
                                {kasir.name}
                            </option>
                        ))}
                    </select>
                </div>
                <button
                    type="submit"
                    className="min-h-[44px] rounded-md bg-[#DC2626] px-4 text-sm font-medium text-white hover:bg-red-700"
                >
                    Tampilkan
                </button>
                <button
                    type="button"
                    onClick={resetFilters}
                    className="min-h-[44px] rounded-md border border-slate-300 px-4 text-sm font-medium text-slate-700 hover:bg-slate-50"
                >
                    Reset
                </button>
            </form>

            <div className="mb-6 flex flex-wrap gap-2">
                <a
                    href={exportUrl('penjualan', 'csv')}
                    className="min-h-[44px] rounded-md border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50"
                >
                    Ekspor CSV (penjualan)
                </a>
                <a
                    href={exportUrl('penjualan', 'xlsx')}
                    className="min-h-[44px] rounded-md border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50"
                >
                    Ekspor Excel (penjualan)
                </a>
                <a
                    href={exportUrl('produk', 'xlsx')}
                    className="min-h-[44px] rounded-md border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50"
                >
                    Ekspor Excel (produk)
                </a>
                <a
                    href={exportUrl('harian', 'xlsx')}
                    className="min-h-[44px] rounded-md border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50"
                >
                    Ekspor Excel (harian)
                </a>
            </div>

            <div className="grid grid-cols-1 gap-6">
                <SectionTable
                    title="Penjualan per hari"
                    headers={['Tanggal', 'Transaksi', 'Omzet', 'Pendapatan bersih', 'HPP', 'Laba kotor']}
                    rows={per_hari.map((r) => [
                        r.tanggal,
                        r.transaksi,
                        formatRupiah(r.omzet),
                        formatRupiah(r.pendapatan_bersih),
                        formatRupiah(r.hpp),
                        formatRupiah(r.laba_kotor),
                    ])}
                    emptyText="Belum ada transaksi selesai pada rentang ini."
                />

                <SectionTable
                    title="Produk terlaris"
                    headers={['Produk', 'Qty terjual', 'Omzet', 'HPP', 'Laba kotor']}
                    rows={per_produk.map((r) => [
                        r.product_name,
                        r.qty,
                        formatRupiah(r.omzet),
                        formatRupiah(r.hpp),
                        formatRupiah(r.laba_kotor),
                    ])}
                    emptyText="Belum ada barang terjual pada rentang ini."
                />

                <SectionTable
                    title="Penjualan per kategori"
                    headers={['Kategori', 'Qty terjual', 'Omzet', 'HPP', 'Laba kotor']}
                    rows={per_kategori.map((r) => [
                        r.kategori,
                        r.qty,
                        formatRupiah(r.omzet),
                        formatRupiah(r.hpp),
                        formatRupiah(r.laba_kotor),
                    ])}
                    emptyText="Belum ada barang terjual pada rentang ini."
                />

                <SectionTable
                    title="Penjualan per kasir"
                    headers={['Kasir', 'Transaksi', 'Omzet', 'Rata-rata']}
                    rows={per_kasir.map((r) => [
                        r.kasir,
                        r.transaksi,
                        formatRupiah(r.omzet),
                        formatRupiah(r.rata_rata_transaksi),
                    ])}
                    emptyText="Belum ada transaksi selesai pada rentang ini."
                />

                <SectionTable
                    title="Penjualan per metode bayar"
                    headers={['Metode', 'Dipakai', 'Total diterima']}
                    rows={per_metode_bayar.map((r) => [
                        r.method,
                        r.dipakai,
                        formatRupiah(r.total),
                    ])}
                    emptyText="Belum ada pembayaran pada rentang ini."
                />

                <SectionTable
                    title="Penjualan per outlet"
                    headers={['Outlet', 'Transaksi', 'Omzet', 'Pendapatan bersih', 'HPP', 'Laba kotor']}
                    rows={per_outlet.map((r) => [
                        r.outlet,
                        r.transaksi,
                        formatRupiah(r.omzet),
                        formatRupiah(r.pendapatan_bersih),
                        formatRupiah(r.hpp),
                        formatRupiah(r.laba_kotor),
                    ])}
                    emptyText="Belum ada transaksi selesai pada rentang ini."
                />

                <div className="rounded-md border border-slate-200 bg-white shadow-sm">
                    <h3 className="border-b border-slate-200 px-5 py-3 text-base font-semibold text-[#0F172A]">
                        Daftar transaksi
                    </h3>
                    {sales.data.length === 0 ? (
                        <p className="px-5 py-4 text-sm text-slate-500">
                            Belum ada transaksi selesai pada rentang ini.
                        </p>
                    ) : (
                        <div className="overflow-x-auto">
                            <table className="w-full text-left text-sm">
                                <thead>
                                    <tr className="border-b border-slate-200 text-xs uppercase text-slate-500">
                                        <th className="px-5 py-3 font-medium">Invoice</th>
                                        <th className="px-5 py-3 font-medium">Tanggal</th>
                                        <th className="px-5 py-3 font-medium">Outlet</th>
                                        <th className="px-5 py-3 font-medium">Kasir</th>
                                        <th className="px-5 py-3 font-medium">Barang</th>
                                        <th className="px-5 py-3 font-medium">Grand total</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    {sales.data.map((sale) => (
                                        <tr key={sale.id} className="border-b border-slate-100 last:border-0">
                                            <td className="px-5 py-3 font-medium text-[#0F172A]">
                                                <Link
                                                    href={route('penjualan.show', sale.id)}
                                                    className="text-[#DC2626] hover:underline"
                                                >
                                                    {sale.invoice_number}
                                                </Link>
                                            </td>
                                            <td className="px-5 py-3 text-slate-700">
                                                {new Date(sale.completed_at).toLocaleString('id-ID')}
                                            </td>
                                            <td className="px-5 py-3 text-slate-700">{sale.outlet?.name}</td>
                                            <td className="px-5 py-3 text-slate-700">{sale.user?.name}</td>
                                            <td className="px-5 py-3 text-slate-700">
                                                {sale.items.reduce((n, i) => n + i.qty, 0)} item
                                            </td>
                                            <td className="px-5 py-3 text-slate-700">
                                                {formatRupiah(sale.grand_total)}
                                            </td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>
                    )}
                    <div className="px-5 py-4">
                        <Pagination links={sales.links} />
                    </div>
                </div>
            </div>

            <p className="mt-6 text-xs text-slate-500">
                Laba kotor = pendapatan bersih (subtotal dikurangi diskon, sebelum PPN) dikurangi HPP.
                HPP memakai harga beli produk saat transaksi, bukan harga beli saat ini.
            </p>
        </AuthenticatedLayout>
    );
}
