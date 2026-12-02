import Pagination from '@/Components/Pagination';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, router } from '@inertiajs/react';
import { useState } from 'react';

const inputClass =
    'mt-1 block w-full min-h-[44px] rounded-md border-slate-300 shadow-sm focus:border-[#DC2626] focus:ring-[#DC2626] text-[#0F172A]';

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

export default function StockIndex({ stocks, movements, warehouses, types, filters }) {
    const [warehouseId, setWarehouseId] = useState(filters.warehouse_id || '');
    const [search, setSearch] = useState(filters.search || '');
    const [type, setType] = useState(filters.type || '');

    const submitFilter = (e) => {
        e.preventDefault();
        router.get(
            route('stok.index'),
            {
                ...(warehouseId ? { warehouse_id: warehouseId } : {}),
                ...(search ? { search } : {}),
                ...(type ? { type } : {}),
            },
            { preserveState: true, replace: true },
        );
    };

    const resetFilter = () => {
        setWarehouseId('');
        setSearch('');
        setType('');
        router.get(route('stok.index'), {}, { preserveState: true, replace: true });
    };

    return (
        <AuthenticatedLayout
            header={
                <h2 className="text-xl font-semibold leading-tight text-[#0F172A]">
                    Stok
                </h2>
            }
        >
            <Head title="Stok" />

            <form
                onSubmit={submitFilter}
                className="mb-5 flex flex-col gap-2 sm:flex-row sm:items-end"
            >
                <div className="sm:w-56">
                    <label
                        htmlFor="warehouse_id"
                        className="block text-sm font-medium text-slate-700"
                    >
                        Gudang
                    </label>
                    <select
                        id="warehouse_id"
                        value={warehouseId}
                        onChange={(e) => setWarehouseId(e.target.value)}
                        className={inputClass}
                    >
                        <option value="">Semua gudang</option>
                        {warehouses.map((warehouse) => (
                            <option key={warehouse.id} value={warehouse.id}>
                                {warehouse.name}
                            </option>
                        ))}
                    </select>
                </div>

                <div className="sm:w-72">
                    <label
                        htmlFor="search"
                        className="block text-sm font-medium text-slate-700"
                    >
                        Cari produk
                    </label>
                    <input
                        id="search"
                        type="search"
                        value={search}
                        onChange={(e) => setSearch(e.target.value)}
                        placeholder="Nama atau SKU"
                        className={inputClass}
                    />
                </div>

                <div className="sm:w-56">
                    <label
                        htmlFor="type"
                        className="block text-sm font-medium text-slate-700"
                    >
                        Jenis mutasi
                    </label>
                    <select
                        id="type"
                        value={type}
                        onChange={(e) => setType(e.target.value)}
                        className={inputClass}
                    >
                        <option value="">Semua jenis</option>
                        {Object.entries(types).map(([value, label]) => (
                            <option key={value} value={value}>
                                {label}
                            </option>
                        ))}
                    </select>
                </div>

                <div className="flex gap-2">
                    <button type="submit" className={btnSecondary}>
                        Tampilkan
                    </button>
                    {(filters.warehouse_id || filters.search || filters.type) && (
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

            <h3 className="mb-3 text-base font-semibold text-[#0F172A]">
                Stok per gudang
            </h3>

            <div className="overflow-hidden rounded-lg border border-slate-200 bg-white">
                <div className="overflow-x-auto">
                    <table className="w-full text-left text-sm">
                        <thead>
                            <tr className="border-b border-slate-200 text-slate-500">
                                <th className="px-5 py-3 font-medium">Produk</th>
                                <th className="px-5 py-3 font-medium">SKU</th>
                                <th className="px-5 py-3 font-medium">Gudang</th>
                                <th className="px-5 py-3 font-medium">Stok gudang</th>
                                <th className="px-5 py-3 font-medium">Stok total</th>
                                <th className="px-5 py-3 font-medium">Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            {stocks.data.length === 0 && (
                                <tr>
                                    <td
                                        colSpan="6"
                                        className="px-5 py-6 text-center text-slate-500"
                                    >
                                        Belum ada stok yang dialokasikan ke
                                        gudang. Alokasikan lewat transfer atau
                                        opname.
                                    </td>
                                </tr>
                            )}
                            {stocks.data.map((row) => (
                                <tr
                                    key={`${row.product_id}-${row.warehouse_id}`}
                                    className="border-b border-slate-100 last:border-0"
                                >
                                    <td className="px-5 py-3 font-medium text-[#0F172A]">
                                        {row.product_name}
                                        <span className="block text-xs font-normal text-slate-500">
                                            {row.category_name || '-'}
                                        </span>
                                    </td>
                                    <td className="px-5 py-3 text-slate-600">
                                        {row.sku}
                                    </td>
                                    <td className="px-5 py-3 text-slate-600">
                                        {row.warehouse_name}
                                    </td>
                                    <td className="px-5 py-3 font-medium text-[#0F172A]">
                                        {row.stock}
                                    </td>
                                    <td className="px-5 py-3 text-slate-600">
                                        {row.total_stock}
                                    </td>
                                    <td className="px-5 py-3">
                                        {row.stock <= row.min_stock ? (
                                            <span className="font-medium text-[#DC2626]">
                                                Menipis
                                            </span>
                                        ) : (
                                            <span className="font-medium text-[#15803D]">
                                                Aman
                                            </span>
                                        )}
                                    </td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                </div>
            </div>

            <Pagination
                links={stocks.links}
                from={stocks.from}
                to={stocks.to}
                total={stocks.total}
            />

            <h3 className="mb-3 mt-8 text-base font-semibold text-[#0F172A]">
                Riwayat mutasi stok
            </h3>

            <div className="overflow-hidden rounded-lg border border-slate-200 bg-white">
                <div className="overflow-x-auto">
                    <table className="w-full text-left text-sm">
                        <thead>
                            <tr className="border-b border-slate-200 text-slate-500">
                                <th className="px-5 py-3 font-medium">Waktu</th>
                                <th className="px-5 py-3 font-medium">Produk</th>
                                <th className="px-5 py-3 font-medium">Gudang</th>
                                <th className="px-5 py-3 font-medium">Jenis</th>
                                <th className="px-5 py-3 font-medium">Perubahan</th>
                                <th className="px-5 py-3 font-medium">Sebelum</th>
                                <th className="px-5 py-3 font-medium">Sesudah</th>
                                <th className="px-5 py-3 font-medium">Oleh</th>
                                <th className="px-5 py-3 font-medium">Catatan</th>
                            </tr>
                        </thead>
                        <tbody>
                            {movements.data.length === 0 && (
                                <tr>
                                    <td
                                        colSpan="9"
                                        className="px-5 py-6 text-center text-slate-500"
                                    >
                                        Belum ada mutasi stok.
                                    </td>
                                </tr>
                            )}
                            {movements.data.map((movement) => (
                                <tr
                                    key={movement.id}
                                    className="border-b border-slate-100 last:border-0"
                                >
                                    <td className="whitespace-nowrap px-5 py-3 text-slate-600">
                                        {formatDate(movement.created_at)}
                                    </td>
                                    <td className="px-5 py-3 font-medium text-[#0F172A]">
                                        {movement.product?.name || '-'}
                                    </td>
                                    <td className="px-5 py-3 text-slate-600">
                                        {movement.warehouse?.name || '-'}
                                    </td>
                                    <td className="px-5 py-3 text-slate-600">
                                        {types[movement.type] || movement.type}
                                    </td>
                                    <td
                                        className={
                                            'px-5 py-3 font-medium ' +
                                            (movement.qty_change > 0
                                                ? 'text-[#15803D]'
                                                : 'text-[#DC2626]')
                                        }
                                    >
                                        {movement.qty_change > 0 ? '+' : ''}
                                        {movement.qty_change}
                                    </td>
                                    <td className="px-5 py-3 text-slate-600">
                                        {movement.stock_before ?? '-'}
                                    </td>
                                    <td className="px-5 py-3 text-slate-600">
                                        {movement.stock_after ?? '-'}
                                    </td>
                                    <td className="px-5 py-3 text-slate-600">
                                        {movement.user?.name || '-'}
                                    </td>
                                    <td className="px-5 py-3 text-slate-600">
                                        {movement.notes || '-'}
                                    </td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                </div>
            </div>

            <Pagination
                links={movements.links}
                from={movements.from}
                to={movements.to}
                total={movements.total}
            />
        </AuthenticatedLayout>
    );
}
