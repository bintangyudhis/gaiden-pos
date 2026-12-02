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

const formatDate = (value) => {
    if (!value) {
        return '-';
    }

    return new Date(value).toLocaleString('id-ID', {
        day: '2-digit',
        month: 'short',
        year: 'numeric',
        hour: '2-digit',
        minute: '2-digit',
    });
};

export default function OpnameIndex({ opnames, statuses, filters }) {
    const [status, setStatus] = useState(filters.status || '');
    const [search, setSearch] = useState(filters.search || '');

    const submitFilter = (e) => {
        e.preventDefault();
        router.get(
            route('opname.index'),
            {
                ...(status ? { status } : {}),
                ...(search ? { search } : {}),
            },
            { preserveState: true, replace: true },
        );
    };

    const resetFilter = () => {
        setStatus('');
        setSearch('');
        router.get(
            route('opname.index'),
            {},
            { preserveState: true, replace: true },
        );
    };

    return (
        <AuthenticatedLayout
            header={
                <h2 className="text-xl font-semibold leading-tight text-[#0F172A]">
                    Opname Stok
                </h2>
            }
        >
            <Head title="Opname Stok" />

            <div className="mb-5 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <form
                    onSubmit={submitFilter}
                    className="flex flex-col gap-2 sm:flex-row sm:items-end"
                >
                    <div className="sm:w-48">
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

                    <div className="sm:w-56">
                        <label
                            htmlFor="search"
                            className="block text-sm font-medium text-slate-700"
                        >
                            Cari nomor
                        </label>
                        <input
                            id="search"
                            type="search"
                            value={search}
                            onChange={(e) => setSearch(e.target.value)}
                            placeholder="OPN-20261202-0001"
                            className={inputClass}
                        />
                    </div>

                    <div className="flex gap-2">
                        <button type="submit" className={btnSecondary}>
                            Tampilkan
                        </button>
                        {(filters.status || filters.search) && (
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

                <Link href={route('opname.create')} className={btnPrimary}>
                    Buat Opname
                </Link>
            </div>

            <div className="overflow-hidden rounded-lg border border-slate-200 bg-white">
                <div className="overflow-x-auto">
                    <table className="w-full text-left text-sm">
                        <thead>
                            <tr className="border-b border-slate-200 text-slate-500">
                                <th className="px-5 py-3 font-medium">Nomor</th>
                                <th className="px-5 py-3 font-medium">Gudang</th>
                                <th className="px-5 py-3 font-medium">Status</th>
                                <th className="px-5 py-3 font-medium">Dibuat</th>
                                <th className="px-5 py-3 font-medium">Oleh</th>
                                <th className="px-5 py-3 font-medium">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            {opnames.data.length === 0 && (
                                <tr>
                                    <td
                                        colSpan="6"
                                        className="px-5 py-6 text-center text-slate-500"
                                    >
                                        Belum ada opname stok.
                                    </td>
                                </tr>
                            )}
                            {opnames.data.map((opname) => (
                                <tr
                                    key={opname.id}
                                    className="border-b border-slate-100 last:border-0"
                                >
                                    <td className="px-5 py-3 font-medium text-[#0F172A]">
                                        {opname.number}
                                    </td>
                                    <td className="px-5 py-3 text-slate-600">
                                        {opname.warehouse?.name || '-'}
                                    </td>
                                    <td className="px-5 py-3">
                                        <span
                                            className={
                                                'font-medium ' +
                                                (opname.status === 'selesai'
                                                    ? 'text-[#15803D]'
                                                    : opname.status ===
                                                        'dibatalkan'
                                                      ? 'text-[#DC2626]'
                                                      : 'text-slate-600')
                                            }
                                        >
                                            {statuses[opname.status] ||
                                                opname.status}
                                        </span>
                                    </td>
                                    <td className="whitespace-nowrap px-5 py-3 text-slate-600">
                                        {formatDate(opname.created_at)}
                                    </td>
                                    <td className="px-5 py-3 text-slate-600">
                                        {opname.creator?.name || '-'}
                                    </td>
                                    <td className="px-5 py-3">
                                        <Link
                                            href={route(
                                                'opname.show',
                                                opname.id,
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
                links={opnames.links}
                from={opnames.from}
                to={opnames.to}
                total={opnames.total}
            />
        </AuthenticatedLayout>
    );
}
