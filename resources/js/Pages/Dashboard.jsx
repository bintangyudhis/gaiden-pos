import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { formatRupiah } from '@/utils/format';
import { Head, Link } from '@inertiajs/react';

function StatCard({ label, value, danger }) {
    return (
        <div className="rounded-lg border border-slate-200 bg-white p-5">
            <p className="text-sm font-medium text-slate-500">{label}</p>
            <p
                className={
                    'mt-2 text-3xl font-bold ' +
                    (danger ? 'text-[#DC2626]' : 'text-[#0F172A]')
                }
            >
                {value}
            </p>
        </div>
    );
}

export default function Dashboard({ stats, low_stock_products, current_shift }) {
    const lowStock = low_stock_products || [];

    return (
        <AuthenticatedLayout
            header={
                <h2 className="text-xl font-semibold leading-tight text-[#0F172A]">
                    Dasbor
                </h2>
            }
        >
            <Head title="Dasbor" />

            <div className="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
                <StatCard label="Produk" value={stats.products_count} />
                <StatCard label="Kategori" value={stats.categories_count} />
                <StatCard label="Pelanggan" value={stats.customers_count} />
                <StatCard
                    label="Stok Menipis"
                    value={stats.low_stock_count}
                    danger={stats.low_stock_count > 0}
                />
            </div>

            <div className="mt-6 rounded-lg border border-slate-200 bg-white">
                <div className="border-b border-slate-200 px-5 py-4">
                    <h3 className="text-base font-semibold text-[#0F172A]">
                        Shift saya
                    </h3>
                </div>
                {current_shift ? (
                    <div className="px-5 py-4 text-sm text-slate-700">
                        <p>
                            <span className="font-medium text-[#0F172A]">
                                {current_shift.outlet_name}
                            </span>{' '}
                            &middot; dibuka{' '}
                            {new Date(current_shift.opened_at).toLocaleString('id-ID')}
                        </p>
                        <p className="mt-1">
                            Modal awal {formatRupiah(current_shift.opening_cash)} &middot;
                            Kas yang seharusnya ada{' '}
                            {formatRupiah(current_shift.expected_cash)}
                        </p>
                        <Link
                            href={route('shift.index')}
                            className="mt-3 inline-flex min-h-[44px] items-center rounded-md bg-[#DC2626] px-4 text-sm font-semibold text-white hover:bg-red-700"
                        >
                            Lihat Shift
                        </Link>
                    </div>
                ) : (
                    <div className="px-5 py-4 text-sm text-slate-700">
                        <p>Belum ada shift terbuka. Buka shift dulu sebelum ke kasir.</p>
                        <Link
                            href={route('shift.index')}
                            className="mt-3 inline-flex min-h-[44px] items-center rounded-md bg-[#DC2626] px-4 text-sm font-semibold text-white hover:bg-red-700"
                        >
                            Buka Shift
                        </Link>
                    </div>
                )}
            </div>

            <div className="mt-6 rounded-lg border border-slate-200 bg-white">
                <div className="border-b border-slate-200 px-5 py-4">
                    <h3 className="text-base font-semibold text-[#0F172A]">
                        Stok menipis
                    </h3>
                </div>

                {lowStock.length === 0 ? (
                    <p className="px-5 py-6 text-sm text-slate-500">
                        Tidak ada produk dengan stok menipis.
                    </p>
                ) : (
                    <div className="overflow-x-auto">
                        <table className="w-full text-left text-sm">
                            <thead>
                                <tr className="border-b border-slate-200 text-slate-500">
                                    <th className="px-5 py-3 font-medium">
                                        Nama
                                    </th>
                                    <th className="px-5 py-3 font-medium">
                                        SKU
                                    </th>
                                    <th className="px-5 py-3 font-medium">
                                        Stok
                                    </th>
                                    <th className="px-5 py-3 font-medium">
                                        Stok Minimum
                                    </th>
                                </tr>
                            </thead>
                            <tbody>
                                {lowStock.map((product) => (
                                    <tr
                                        key={product.id}
                                        className="border-b border-slate-100 last:border-0"
                                    >
                                        <td className="px-5 py-3 font-medium text-[#0F172A]">
                                            {product.name}
                                        </td>
                                        <td className="px-5 py-3 text-slate-600">
                                            {product.sku}
                                        </td>
                                        <td className="px-5 py-3 font-semibold text-[#DC2626]">
                                            {product.stock}
                                        </td>
                                        <td className="px-5 py-3 text-slate-600">
                                            {product.min_stock}
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                )}
            </div>

            <div className="mt-6">
                <h3 className="mb-3 text-base font-semibold text-[#0F172A]">
                    Tautan cepat
                </h3>
                <div className="flex flex-wrap gap-3">
                    <Link
                        href={route('produk.index')}
                        className="inline-flex min-h-[44px] items-center justify-center rounded-md bg-[#DC2626] px-5 text-sm font-semibold text-white hover:bg-red-700"
                    >
                        Produk
                    </Link>
                    <Link
                        href={route('kategori.index')}
                        className="inline-flex min-h-[44px] items-center justify-center rounded-md border border-slate-300 bg-white px-5 text-sm font-semibold text-[#0F172A] hover:bg-slate-50"
                    >
                        Kategori
                    </Link>
                    <Link
                        href={route('pelanggan.index')}
                        className="inline-flex min-h-[44px] items-center justify-center rounded-md border border-slate-300 bg-white px-5 text-sm font-semibold text-[#0F172A] hover:bg-slate-50"
                    >
                        Pelanggan
                    </Link>
                </div>
            </div>
        </AuthenticatedLayout>
    );
}
