import Pagination from '@/Components/Pagination';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, router } from '@inertiajs/react';
import { useState } from 'react';

const inputClass =
    'min-h-[44px] rounded-md border-slate-300 shadow-sm focus:border-[#DC2626] focus:ring-[#DC2626] text-[#0F172A] text-sm';

const btnSecondary =
    'inline-flex min-h-[44px] items-center justify-center rounded-md border border-slate-300 bg-white px-5 py-2 text-sm font-semibold text-[#0F172A] hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-slate-400 focus:ring-offset-2';

const ACTION_LABELS = {
    login: 'Masuk',
    'penjualan-dibuat': 'Penjualan dibuat',
    'penjualan-dibatalkan': 'Penjualan dibatalkan',
    'shift-dibuka': 'Shift dibuka',
    'shift-ditutup': 'Shift ditutup',
    'pengguna-dibuat': 'Pengguna dibuat',
    'pengguna-diubah': 'Pengguna diubah',
    'pengguna-dihapus': 'Pengguna dihapus',
};

function actionLabel(action) {
    return ACTION_LABELS[action] || action;
}

export default function LogIndex({ logs, users, actions, filters }) {
    const [userId, setUserId] = useState(filters.user_id || '');
    const [action, setAction] = useState(filters.action || '');
    const [dari, setDari] = useState(filters.dari || '');
    const [sampai, setSampai] = useState(filters.sampai || '');

    const applyFilters = (e) => {
        e.preventDefault();
        router.get(
            route('log.index'),
            {
                ...(userId ? { user_id: userId } : {}),
                ...(action ? { action } : {}),
                ...(dari ? { dari } : {}),
                ...(sampai ? { sampai } : {}),
            },
            { preserveState: true, replace: true },
        );
    };

    return (
        <AuthenticatedLayout
            header={
                <h2 className="text-xl font-semibold leading-tight text-[#0F172A]">
                    Log Aktivitas
                </h2>
            }
        >
            <Head title="Log Aktivitas" />

            <form
                onSubmit={applyFilters}
                className="mb-5 flex flex-col gap-2 sm:flex-row sm:flex-wrap sm:items-center"
            >
                <select
                    value={userId}
                    onChange={(e) => setUserId(e.target.value)}
                    className={inputClass}
                    aria-label="Filter pengguna"
                >
                    <option value="">Semua pengguna</option>
                    {users.map((user) => (
                        <option key={user.id} value={user.id}>
                            {user.name}
                        </option>
                    ))}
                </select>
                <select
                    value={action}
                    onChange={(e) => setAction(e.target.value)}
                    className={inputClass}
                    aria-label="Filter aksi"
                >
                    <option value="">Semua aksi</option>
                    {actions.map((item) => (
                        <option key={item} value={item}>
                            {actionLabel(item)}
                        </option>
                    ))}
                </select>
                <input
                    type="date"
                    value={dari}
                    onChange={(e) => setDari(e.target.value)}
                    className={inputClass}
                    aria-label="Dari tanggal"
                />
                <input
                    type="date"
                    value={sampai}
                    onChange={(e) => setSampai(e.target.value)}
                    className={inputClass}
                    aria-label="Sampai tanggal"
                />
                <button type="submit" className={btnSecondary}>
                    Terapkan
                </button>
            </form>

            <div className="rounded-md border border-slate-200 bg-white shadow-sm">
                {logs.data.length === 0 ? (
                    <p className="px-5 py-4 text-sm text-slate-500">
                        Belum ada aktivitas yang tercatat.
                    </p>
                ) : (
                    <div className="overflow-x-auto">
                        <table className="w-full text-left text-sm">
                            <thead>
                                <tr className="border-b border-slate-200 text-xs uppercase text-slate-500">
                                    <th className="px-5 py-3 font-medium">Waktu</th>
                                    <th className="px-5 py-3 font-medium">Pengguna</th>
                                    <th className="px-5 py-3 font-medium">Aksi</th>
                                    <th className="px-5 py-3 font-medium">Keterangan</th>
                                    <th className="px-5 py-3 font-medium">Outlet</th>
                                    <th className="px-5 py-3 font-medium">IP</th>
                                </tr>
                            </thead>
                            <tbody>
                                {logs.data.map((log) => (
                                    <tr
                                        key={log.id}
                                        className="border-b border-slate-100 last:border-0"
                                    >
                                        <td className="px-5 py-3 text-slate-700">
                                            {new Date(log.created_at).toLocaleString('id-ID')}
                                        </td>
                                        <td className="px-5 py-3 font-medium text-[#0F172A]">
                                            {log.user ? log.user.name : 'Sistem'}
                                        </td>
                                        <td className="px-5 py-3 text-slate-700">
                                            {actionLabel(log.action)}
                                        </td>
                                        <td className="px-5 py-3 text-slate-700">
                                            {log.description}
                                        </td>
                                        <td className="px-5 py-3 text-slate-700">
                                            {log.outlet ? log.outlet.name : '-'}
                                        </td>
                                        <td className="px-5 py-3 text-slate-700">
                                            {log.ip_address || '-'}
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                )}
            </div>

            <div className="mt-4">
                <Pagination links={logs.links} />
            </div>
        </AuthenticatedLayout>
    );
}
