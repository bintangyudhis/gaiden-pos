import Pagination from '@/Components/Pagination';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, Link } from '@inertiajs/react';

export default function PointHistory({ customer, history }) {
    return (
        <AuthenticatedLayout
            header={
                <div className="flex flex-wrap items-center justify-between gap-3">
                    <h2 className="text-xl font-semibold leading-tight text-[#0F172A]">
                        Riwayat Poin: {customer.name}
                    </h2>
                    <Link
                        href={route('pelanggan.index')}
                        className="inline-flex min-h-[44px] items-center justify-center rounded-md border border-slate-300 bg-white px-5 py-2 text-sm font-semibold text-[#0F172A] hover:bg-slate-50"
                    >
                        Kembali ke Pelanggan
                    </Link>
                </div>
            }
        >
            <Head title={`Riwayat Poin ${customer.name}`} />

            <div className="mb-5 rounded-lg border border-slate-200 bg-white px-5 py-4">
                <p className="text-sm text-slate-600">
                    {customer.is_member ? 'Member' : 'Bukan member'} &middot;{' '}
                    {customer.phone || 'tanpa telepon'}
                </p>
                <p className="mt-1 text-lg font-bold text-[#0F172A]">
                    Saldo poin: {customer.points} poin
                    <span className="ml-2 text-sm font-medium text-slate-500">
                        (1 poin = Rp100 saat ditukar)
                    </span>
                </p>
            </div>

            <div className="overflow-hidden rounded-lg border border-slate-200 bg-white">
                <div className="overflow-x-auto">
                    <table className="w-full text-left text-sm">
                        <thead>
                            <tr className="border-b border-slate-200 text-slate-500">
                                <th className="px-5 py-3 font-medium">Tanggal</th>
                                <th className="px-5 py-3 font-medium">Jenis</th>
                                <th className="px-5 py-3 font-medium">Poin</th>
                                <th className="px-5 py-3 font-medium">Saldo Akhir</th>
                                <th className="px-5 py-3 font-medium">Keterangan</th>
                                <th className="px-5 py-3 font-medium">Struk</th>
                            </tr>
                        </thead>
                        <tbody>
                            {history.data.length === 0 && (
                                <tr>
                                    <td
                                        colSpan="6"
                                        className="px-5 py-6 text-center text-slate-500"
                                    >
                                        Belum ada riwayat poin.
                                    </td>
                                </tr>
                            )}
                            {history.data.map((row) => (
                                <tr
                                    key={row.id}
                                    className="border-b border-slate-100 last:border-0"
                                >
                                    <td className="px-5 py-3 text-slate-600">
                                        {new Date(row.created_at).toLocaleString(
                                            'id-ID',
                                            {
                                                day: '2-digit',
                                                month: 'short',
                                                year: 'numeric',
                                                hour: '2-digit',
                                                minute: '2-digit',
                                            },
                                        )}
                                    </td>
                                    <td className="px-5 py-3">
                                        {row.type === 'earn' ? (
                                            <span className="font-medium text-[#15803D]">
                                                Dapat poin
                                            </span>
                                        ) : (
                                            <span className="font-medium text-[#DC2626]">
                                                Tukar poin
                                            </span>
                                        )}
                                    </td>
                                    <td className="px-5 py-3 font-medium text-[#0F172A]">
                                        {row.points > 0 ? '+' : ''}
                                        {row.points}
                                    </td>
                                    <td className="px-5 py-3 text-slate-600">
                                        {row.balance_after}
                                    </td>
                                    <td className="px-5 py-3 text-slate-600">
                                        {row.note || '-'}
                                    </td>
                                    <td className="px-5 py-3 text-slate-600">
                                        {row.sale ? row.sale.invoice_number : '-'}
                                    </td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                </div>
            </div>

            <Pagination
                links={history.links}
                from={history.from}
                to={history.to}
                total={history.total}
            />
        </AuthenticatedLayout>
    );
}
