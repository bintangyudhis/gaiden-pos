import Pagination from '@/Components/Pagination';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, Link, router } from '@inertiajs/react';
import { useState } from 'react';

const inputClass =
    'mt-1 block w-full min-h-[44px] rounded-md border-slate-300 shadow-sm focus:border-[#DC2626] focus:ring-[#DC2626] text-[#0F172A]';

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

const isOverdue = (debt) => {
    if (!debt.due_date) {
        return false;
    }

    return new Date(debt.due_date) < new Date(new Date().toDateString());
};

export default function HutangIndex({ debts, summary, suppliers, filters }) {
    const [supplierId, setSupplierId] = useState(filters.supplier_id || '');
    const [jatuhTempo, setJatuhTempo] = useState(Boolean(filters.jatuh_tempo));

    const submitFilter = (e) => {
        e.preventDefault();
        router.get(
            route('hutang.index'),
            {
                ...(supplierId ? { supplier_id: supplierId } : {}),
                ...(jatuhTempo ? { jatuh_tempo: 1 } : {}),
            },
            { preserveState: true, replace: true },
        );
    };

    const resetFilter = () => {
        setSupplierId('');
        setJatuhTempo(false);
        router.get(
            route('hutang.index'),
            {},
            { preserveState: true, replace: true },
        );
    };

    return (
        <AuthenticatedLayout
            header={
                <h2 className="text-xl font-semibold leading-tight text-[#0F172A]">
                    Hutang Pemasok
                </h2>
            }
        >
            <Head title="Hutang Pemasok" />

            <div className="mb-5 grid grid-cols-1 gap-4 sm:grid-cols-3">
                <div className="rounded-lg border border-slate-200 bg-white p-5">
                    <p className="text-sm text-slate-500">Total hutang</p>
                    <p className="mt-1 text-xl font-semibold text-[#0F172A]">
                        {formatRupiah(summary.total_remaining)}
                    </p>
                </div>
                <div className="rounded-lg border border-slate-200 bg-white p-5">
                    <p className="text-sm text-slate-500">PO belum lunas</p>
                    <p className="mt-1 text-xl font-semibold text-[#0F172A]">
                        {summary.po_count} PO
                    </p>
                </div>
                <div className="rounded-lg border border-slate-200 bg-white p-5">
                    <p className="text-sm text-slate-500">
                        Sudah jatuh tempo
                    </p>
                    <p className="mt-1 text-xl font-semibold text-[#DC2626]">
                        {formatRupiah(summary.overdue_remaining)}
                    </p>
                </div>
            </div>

            <div className="mb-5">
                <form
                    onSubmit={submitFilter}
                    className="flex flex-col gap-2 sm:flex-row sm:items-end"
                >
                    <div className="sm:w-56">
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

                    <label className="inline-flex min-h-[44px] cursor-pointer items-center gap-2 text-sm font-medium text-slate-700">
                        <input
                            type="checkbox"
                            checked={jatuhTempo}
                            onChange={(e) => setJatuhTempo(e.target.checked)}
                            className="h-5 w-5 rounded border-slate-300 accent-[#DC2626]"
                        />
                        Hanya yang jatuh tempo
                    </label>

                    <div className="flex gap-2">
                        <button type="submit" className={btnSecondary}>
                            Tampilkan
                        </button>
                        {(filters.supplier_id || filters.jatuh_tempo) && (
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
            </div>

            <div className="overflow-hidden rounded-lg border border-slate-200 bg-white">
                <div className="overflow-x-auto">
                    <table className="w-full text-left text-sm">
                        <thead>
                            <tr className="border-b border-slate-200 text-slate-500">
                                <th className="px-5 py-3 font-medium">Nomor PO</th>
                                <th className="px-5 py-3 font-medium">
                                    Pemasok
                                </th>
                                <th className="px-5 py-3 font-medium">Total</th>
                                <th className="px-5 py-3 font-medium">
                                    Terbayar
                                </th>
                                <th className="px-5 py-3 font-medium">
                                    Sisa hutang
                                </th>
                                <th className="px-5 py-3 font-medium">
                                    Jatuh tempo
                                </th>
                                <th className="px-5 py-3 font-medium">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            {debts.data.length === 0 && (
                                <tr>
                                    <td
                                        colSpan="7"
                                        className="px-5 py-6 text-center text-slate-500"
                                    >
                                        Tidak ada hutang pemasok.
                                    </td>
                                </tr>
                            )}
                            {debts.data.map((debt) => (
                                <tr
                                    key={debt.id}
                                    className="border-b border-slate-100 last:border-0"
                                >
                                    <td className="px-5 py-3 font-medium text-[#0F172A]">
                                        {debt.number}
                                    </td>
                                    <td className="px-5 py-3 text-slate-600">
                                        {debt.supplier?.name || '-'}
                                    </td>
                                    <td className="whitespace-nowrap px-5 py-3 text-slate-600">
                                        {formatRupiah(debt.total)}
                                    </td>
                                    <td className="whitespace-nowrap px-5 py-3 text-slate-600">
                                        {formatRupiah(debt.paid_amount)}
                                    </td>
                                    <td className="whitespace-nowrap px-5 py-3 font-medium text-[#DC2626]">
                                        {formatRupiah(
                                            Number(debt.total) -
                                                Number(debt.paid_amount),
                                        )}
                                    </td>
                                    <td className="whitespace-nowrap px-5 py-3">
                                        <span
                                            className={
                                                isOverdue(debt)
                                                    ? 'font-medium text-[#DC2626]'
                                                    : 'text-slate-600'
                                            }
                                        >
                                            {formatDate(debt.due_date)}
                                            {isOverdue(debt)
                                                ? ' (lewat)'
                                                : ''}
                                        </span>
                                    </td>
                                    <td className="px-5 py-3">
                                        <Link
                                            href={route(
                                                'pembelian.show',
                                                debt.id,
                                            )}
                                            className="inline-flex min-h-[44px] items-center rounded-md border border-slate-300 bg-white px-3 text-sm font-medium text-[#0F172A] hover:bg-slate-50"
                                        >
                                            Detail &amp; Bayar
                                        </Link>
                                    </td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                </div>
            </div>

            <Pagination
                links={debts.links}
                from={debts.from}
                to={debts.to}
                total={debts.total}
            />
        </AuthenticatedLayout>
    );
}
