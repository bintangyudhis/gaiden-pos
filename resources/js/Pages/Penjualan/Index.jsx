import Pagination from '@/Components/Pagination';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { formatRupiah } from '@/utils/format';
import { Head, Link, router } from '@inertiajs/react';
import { useState } from 'react';

const inputClass =
    'min-h-[44px] rounded-md border-slate-300 shadow-sm focus:border-[#DC2626] focus:ring-[#DC2626] text-[#0F172A] text-sm';

const STATUS_LABEL = {
    held: 'Ditahan',
    completed: 'Selesai',
    voided: 'Batal',
};

const STATUS_CLASS = {
    held: 'bg-amber-100 text-amber-800',
    completed: 'bg-green-100 text-green-800',
    voided: 'bg-red-100 text-red-800',
};

export default function PenjualanIndex({ sales, outlets, filters, summary }) {
    const [search, setSearch] = useState(filters.search || '');
    const [outletId, setOutletId] = useState(filters.outlet_id || '');
    const [status, setStatus] = useState(filters.status || '');
    const [dari, setDari] = useState(filters.dari || '');
    const [sampai, setSampai] = useState(filters.sampai || '');

    const applyFilters = (e) => {
        e.preventDefault();
        const params = {};
        if (search) params.search = search;
        if (outletId) params.outlet_id = outletId;
        if (status) params.status = status;
        if (dari) params.dari = dari;
        if (sampai) params.sampai = sampai;
        router.get(route('penjualan.index'), params, { preserveState: true, replace: true });
    };

    const resetFilters = () => {
        setSearch('');
        setOutletId('');
        setStatus('');
        setDari('');
        setSampai('');
        router.get(route('penjualan.index'), {}, { replace: true });
    };

    return (
        <AuthenticatedLayout
            header={
                <h2 className="text-xl font-semibold leading-tight text-[#0F172A]">
                    Riwayat Penjualan
                </h2>
            }
        >
            <Head title="Riwayat Penjualan" />

            <div className="mb-6 grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div className="rounded-md border border-slate-200 bg-white p-5 shadow-sm">
                    <p className="text-sm text-slate-600">Transaksi selesai</p>
                    <p className="mt-1 text-2xl font-bold text-[#0F172A]">
                        {summary.total_completed}
                    </p>
                </div>
                <div className="rounded-md border border-slate-200 bg-white p-5 shadow-sm">
                    <p className="text-sm text-slate-600">Total omzet</p>
                    <p className="mt-1 text-2xl font-bold text-[#DC2626]">
                        {formatRupiah(summary.total_omzet)}
                    </p>
                </div>
            </div>

            <form
                onSubmit={applyFilters}
                className="mb-5 flex flex-wrap items-end gap-2 rounded-md border border-slate-200 bg-white p-4 shadow-sm"
            >
                <div>
                    <label className="text-xs font-medium text-slate-600" htmlFor="cari">
                        No. struk
                    </label>
                    <input
                        id="cari"
                        type="text"
                        value={search}
                        onChange={(e) => setSearch(e.target.value)}
                        placeholder="INV-..."
                        className={inputClass + ' mt-1 block w-48'}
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
                    <label className="text-xs font-medium text-slate-600" htmlFor="status">
                        Status
                    </label>
                    <select
                        id="status"
                        value={status}
                        onChange={(e) => setStatus(e.target.value)}
                        className={inputClass + ' mt-1 block'}
                    >
                        <option value="">Semua status</option>
                        <option value="completed">Selesai</option>
                        <option value="held">Ditahan</option>
                        <option value="voided">Batal</option>
                    </select>
                </div>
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
                <button
                    type="submit"
                    className="inline-flex min-h-[44px] items-center justify-center rounded-md bg-[#DC2626] px-5 py-2 text-sm font-semibold text-white hover:bg-red-700"
                >
                    Filter
                </button>
                <button
                    type="button"
                    onClick={resetFilters}
                    className="inline-flex min-h-[44px] items-center justify-center rounded-md border border-slate-300 bg-white px-5 py-2 text-sm font-semibold text-[#0F172A] hover:bg-slate-50"
                >
                    Reset
                </button>
            </form>

            <div className="overflow-x-auto rounded-md border border-slate-200 bg-white shadow-sm">
                <table className="w-full min-w-[720px] text-left text-sm">
                    <thead className="border-b border-slate-200 bg-slate-50">
                        <tr>
                            <th className="px-4 py-3 font-semibold text-[#0F172A]">No. Struk</th>
                            <th className="px-4 py-3 font-semibold text-[#0F172A]">Tanggal</th>
                            <th className="px-4 py-3 font-semibold text-[#0F172A]">Outlet</th>
                            <th className="px-4 py-3 font-semibold text-[#0F172A]">Kasir</th>
                            <th className="px-4 py-3 font-semibold text-[#0F172A]">Pelanggan</th>
                            <th className="px-4 py-3 text-right font-semibold text-[#0F172A]">Total</th>
                            <th className="px-4 py-3 font-semibold text-[#0F172A]">Promo</th>
                            <th className="px-4 py-3 font-semibold text-[#0F172A]">Status</th>
                            <th className="px-4 py-3 font-semibold text-[#0F172A]">Aksi</th>
                        </tr>
                    </thead>
                    <tbody className="divide-y divide-slate-100">
                        {sales.data.map((sale) => (
                            <tr key={sale.id} className="hover:bg-slate-50">
                                <td className="px-4 py-3 font-medium text-[#0F172A]">
                                    {sale.invoice_number}
                                </td>
                                <td className="px-4 py-3 text-slate-600">
                                    {new Date(sale.created_at).toLocaleString('id-ID')}
                                </td>
                                <td className="px-4 py-3 text-slate-600">{sale.outlet?.name}</td>
                                <td className="px-4 py-3 text-slate-600">{sale.user?.name}</td>
                                <td className="px-4 py-3 text-slate-600">
                                    {sale.customer?.name || '-'}
                                </td>
                                <td className="px-4 py-3 text-right font-semibold text-[#0F172A]">
                                    {formatRupiah(sale.grand_total)}
                                </td>
                                <td className="px-4 py-3 text-slate-600">
                                    {sale.promo_code || '-'}
                                </td>
                                <td className="px-4 py-3">
                                    <span
                                        className={
                                            'inline-flex rounded-full px-2.5 py-0.5 text-xs font-semibold ' +
                                            STATUS_CLASS[sale.status]
                                        }
                                    >
                                        {STATUS_LABEL[sale.status]}
                                    </span>
                                </td>
                                <td className="px-4 py-3">
                                    <Link
                                        href={route('penjualan.show', sale.id)}
                                        className="font-medium text-[#DC2626] hover:underline"
                                    >
                                        Detail
                                    </Link>
                                </td>
                            </tr>
                        ))}
                    </tbody>
                </table>
                {sales.data.length === 0 && (
                    <p className="px-4 py-8 text-center text-sm text-slate-500">
                        Belum ada transaksi yang cocok dengan filter.
                    </p>
                )}
            </div>

            <div className="mt-5">
                <Pagination links={sales.links} />
            </div>
        </AuthenticatedLayout>
    );
}
