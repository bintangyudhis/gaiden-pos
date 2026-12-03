import Pagination from '@/Components/Pagination';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, Link, router } from '@inertiajs/react';
import { useState } from 'react';

const inputClass =
    'mt-1 block w-full min-h-[44px] rounded-md border-slate-300 shadow-sm focus:border-[#DC2626] focus:ring-[#DC2626] text-[#0F172A]';

const btnPrimary =
    'inline-flex min-h-[44px] items-center justify-center rounded-md bg-[#DC2626] px-5 py-2 text-sm font-semibold text-white hover:bg-red-700 focus:outline-none focus:ring-2 focus:ring-[#DC2626] focus:ring-offset-2 disabled:opacity-50';

const btnSecondary =
    'inline-flex min-h-[44px] items-center justify-center rounded-md border border-slate-300 bg-white px-5 py-2 text-sm font-semibold text-[#0F172A] hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-slate-400 focus:ring-offset-2';

const formatRupiah = (value) =>
    'Rp' + Number(value || 0).toLocaleString('id-ID');

const formatDate = (value) => {
    if (!value) {
        return '-';
    }

    return new Date(value).toLocaleDateString('id-ID', {
        day: '2-digit',
        month: 'short',
        year: 'numeric',
    });
};

export default function PembelianIndex({
    purchases,
    statuses,
    suppliers,
    filters,
}) {
    const [status, setStatus] = useState(filters.status || '');
    const [supplierId, setSupplierId] = useState(filters.supplier_id || '');
    const [search, setSearch] = useState(filters.search || '');

    const submitFilter = (e) => {
        e.preventDefault();
        router.get(
            route('pembelian.index'),
            {
                ...(status ? { status } : {}),
                ...(supplierId ? { supplier_id: supplierId } : {}),
                ...(search ? { search } : {}),
            },
            { preserveState: true, replace: true },
        );
    };

    const resetFilter = () => {
        setStatus('');
        setSupplierId('');
        setSearch('');
        router.get(
            route('pembelian.index'),
            {},
            { preserveState: true, replace: true },
        );
    };

    return (
        <AuthenticatedLayout
            header={
                <h2 className="text-xl font-semibold leading-tight text-[#0F172A]">
                    Pembelian
                </h2>
            }
        >
            <Head title="Pembelian" />

            <div className="mb-5 flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between">
                <form
                    onSubmit={submitFilter}
                    className="flex flex-col gap-2 sm:flex-row sm:items-end"
                >
                    <div className="sm:w-44">
                        <label
                            htmlFor="status"
                            className="block text-sm font-medium text-slate-700"
                        >
                            Status
                        </label>
                        <select
                            id="status"
                            value={status}
                            onChange={(e) => setStatus(e.target.value)}
                            className={inputClass}
                        >
                            <option value="">Semua status</option>
                            {Object.entries(statuses).map(([value, label]) => (
                                <option key={value} value={value}>
                                    {label}
                                </option>
                            ))}
                        </select>
                    </div>

                    <div className="sm:w-48">
                        <label
                            htmlFor="supplier"
                            className="block text-sm font-medium text-slate-700"
                        >
                            Pemasok
                        </label>
                        <select
                            id="supplier"
                            value={supplierId}
                            onChange={(e) => setSupplierId(e.target.value)}
                            className={inputClass}
                        >
                            <option value="">Semua pemasok</option>
                            {suppliers.map((supplier) => (
                                <option key={supplier.id} value={supplier.id}>
                                    {supplier.name}
                                </option>
                            ))}
                        </select>
                    </div>

                    <div className="sm:w-48">
                        <label
                            htmlFor="search"
                            className="block text-sm font-medium text-slate-700"
                        >
                            Cari nomor PO
                        </label>
                        <input
                            id="search"
                            type="search"
                            value={search}
                            onChange={(e) => setSearch(e.target.value)}
                            placeholder="PO-20261203-0001"
                            className={inputClass}
                        />
                    </div>

                    <div className="flex gap-2">
                        <button type="submit" className={btnSecondary}>
                            Tampilkan
                        </button>
                        {(filters.status ||
                            filters.supplier_id ||
                            filters.search) && (
                            <button
                                type="button"
                                onClick={resetFilter}
                                className={btnSecondary}
                            >
                                Reset
                            </button>
                        )}
                    </div>
                </form>

                <Link href={route('pembelian.create')} className={btnPrimary}>
                    Buat PO
                </Link>
            </div>

            <div className="overflow-hidden rounded-lg border border-slate-200 bg-white">
                <div className="overflow-x-auto">
                    <table className="w-full text-left text-sm">
                        <thead>
                            <tr className="border-b border-slate-200 text-slate-500">
                                <th className="px-5 py-3 font-medium">Nomor</th>
                                <th className="px-5 py-3 font-medium">
                                    Pemasok
                                </th>
                                <th className="px-5 py-3 font-medium">
                                    Gudang
                                </th>
                                <th className="px-5 py-3 font-medium">Total</th>
                                <th className="px-5 py-3 font-medium">
                                    Terbayar
                                </th>
                                <th className="px-5 py-3 font-medium">Sisa</th>
                                <th className="px-5 py-3 font-medium">
                                    Status
                                </th>
                                <th className="px-5 py-3 font-medium">
                                    Jatuh tempo
                                </th>
                                <th className="px-5 py-3 font-medium">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            {purchases.data.length === 0 && (
                                <tr>
                                    <td
                                        colSpan="9"
                                        className="px-5 py-6 text-center text-slate-500"
                                    >
                                        Belum ada PO pembelian.
                                    </td>
                                </tr>
                            )}
                            {purchases.data.map((purchase) => (
                                <tr
                                    key={purchase.id}
                                    className="border-b border-slate-100 last:border-0"
                                >
                                    <td className="px-5 py-3 font-medium text-[#0F172A]">
                                        {purchase.number}
                                    </td>
                                    <td className="px-5 py-3 text-slate-600">
                                        {purchase.supplier?.name || '-'}
                                    </td>
                                    <td className="px-5 py-3 text-slate-600">
                                        {purchase.warehouse?.name || '-'}
                                    </td>
                                    <td className="whitespace-nowrap px-5 py-3 font-medium text-[#0F172A]">
                                        {formatRupiah(purchase.total)}
                                    </td>
                                    <td className="whitespace-nowrap px-5 py-3 text-slate-600">
                                        {formatRupiah(purchase.paid_amount)}
                                    </td>
                                    <td className="whitespace-nowrap px-5 py-3 font-medium text-[#0F172A]">
                                        {formatRupiah(
                                            Number(purchase.total) -
                                                Number(purchase.paid_amount),
                                        )}
                                    </td>
                                    <td className="px-5 py-3">
                                        <span
                                            className={
                                                'font-medium ' +
                                                (purchase.status === 'diterima'
                                                    ? 'text-[#15803D]'
                                                    : purchase.status ===
                                                        'dibatalkan'
                                                      ? 'text-[#DC2626]'
                                                      : 'text-slate-600')
                                            }
                                        >
                                            {statuses[purchase.status] ||
                                                purchase.status}
                                        </span>
                                    </td>
                                    <td className="whitespace-nowrap px-5 py-3 text-slate-600">
                                        {formatDate(purchase.due_date)}
                                    </td>
                                    <td className="px-5 py-3">
                                        <Link
                                            href={route(
                                                'pembelian.show',
                                                purchase.id,
                                            )}
                                            className="inline-flex min-h-[44px] items-center rounded-md border border-slate-300 bg-white px-3 text-sm font-medium text-[#0F172A] hover:bg-slate-50"
                                        >
                                            Detail
                                        </Link>
                                    </td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                </div>
            </div>

            <Pagination
                links={purchases.links}
                from={purchases.from}
                to={purchases.to}
                total={purchases.total}
            />
        </AuthenticatedLayout>
    );
}
