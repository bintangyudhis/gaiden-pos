import InputError from '@/Components/InputError';
import Modal from '@/Components/Modal';
import Pagination from '@/Components/Pagination';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { formatRupiah } from '@/utils/format';
import { Head, router, useForm } from '@inertiajs/react';
import { useState } from 'react';

const inputClass =
    'mt-1 block w-full min-h-[44px] rounded-md border-slate-300 shadow-sm focus:border-[#DC2626] focus:ring-[#DC2626] text-[#0F172A]';

const btnPrimary =
    'inline-flex min-h-[44px] items-center justify-center rounded-md bg-[#DC2626] px-5 py-2 text-sm font-semibold text-white hover:bg-red-700 focus:outline-none focus:ring-2 focus:ring-[#DC2626] focus:ring-offset-2 disabled:opacity-50';

const btnSecondary =
    'inline-flex min-h-[44px] items-center justify-center rounded-md border border-slate-300 bg-white px-5 py-2 text-sm font-semibold text-[#0F172A] hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-slate-400 focus:ring-offset-2';

const btnDanger =
    'inline-flex min-h-[44px] items-center justify-center rounded-md bg-[#DC2626] px-5 py-2 text-sm font-semibold text-white hover:bg-red-700 disabled:opacity-50';

const emptyForm = {
    category_id: '',
    unit_id: '',
    name: '',
    sku: '',
    barcode: '',
    description: '',
    purchase_price: '',
    selling_price: '',
    stock: 0,
    min_stock: 0,
    is_active: true,
};

export default function ProductIndex({ products, categories, units, filters }) {
    const [search, setSearch] = useState(filters.search || '');
    const [categoryId, setCategoryId] = useState(filters.category_id || '');
    const [showForm, setShowForm] = useState(false);
    const [editing, setEditing] = useState(null);
    const [deleting, setDeleting] = useState(null);

    const { data, setData, post, put, processing, errors, reset } =
        useForm(emptyForm);

    const applyFilters = (nextSearch, nextCategoryId) => {
        const params = {};
        if (nextSearch) params.search = nextSearch;
        if (nextCategoryId) params.category_id = nextCategoryId;
        router.get(route('produk.index'), params, {
            preserveState: true,
            replace: true,
        });
    };

    const submitSearch = (e) => {
        e.preventDefault();
        applyFilters(search, categoryId);
    };

    const openCreate = () => {
        reset();
        setData(emptyForm);
        setEditing(null);
        setShowForm(true);
    };

    const openEdit = (product) => {
        setData({
            category_id: product.category_id,
            unit_id: product.unit_id,
            name: product.name,
            sku: product.sku,
            barcode: product.barcode || '',
            description: product.description || '',
            purchase_price: product.purchase_price,
            selling_price: product.selling_price,
            stock: product.stock,
            min_stock: product.min_stock,
            is_active: product.is_active,
        });
        setEditing(product);
        setShowForm(true);
    };

    const closeForm = () => {
        setShowForm(false);
        setEditing(null);
        reset();
    };

    const submitForm = (e) => {
        e.preventDefault();

        if (editing) {
            put(route('produk.update', editing.id), {
                onSuccess: closeForm,
            });
        } else {
            post(route('produk.store'), {
                onSuccess: closeForm,
            });
        }
    };

    const confirmDelete = () => {
        router.delete(route('produk.destroy', deleting.id), {
            onSuccess: () => setDeleting(null),
        });
    };

    return (
        <AuthenticatedLayout
            header={
                <h2 className="text-xl font-semibold leading-tight text-[#0F172A]">
                    Produk
                </h2>
            }
        >
            <Head title="Produk" />

            <div className="mb-5 flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between">
                <form
                    onSubmit={submitSearch}
                    className="flex flex-col gap-2 sm:flex-row"
                >
                    <input
                        type="search"
                        value={search}
                        onChange={(e) => setSearch(e.target.value)}
                        placeholder="Cari nama, SKU, atau barcode"
                        className="min-h-[44px] w-full rounded-md border-slate-300 shadow-sm focus:border-[#DC2626] focus:ring-[#DC2626] text-[#0F172A] sm:w-72"
                    />
                    <select
                        value={categoryId}
                        onChange={(e) => {
                            setCategoryId(e.target.value);
                            applyFilters(search, e.target.value);
                        }}
                        className="min-h-[44px] rounded-md border-slate-300 shadow-sm focus:border-[#DC2626] focus:ring-[#DC2626] text-[#0F172A]"
                    >
                        <option value="">Semua kategori</option>
                        {categories.map((category) => (
                            <option key={category.id} value={category.id}>
                                {category.name}
                            </option>
                        ))}
                    </select>
                    <button type="submit" className={btnSecondary}>
                        Cari
                    </button>
                    {(filters.search || filters.category_id) && (
                        <button
                            type="button"
                            onClick={() => {
                                setSearch('');
                                setCategoryId('');
                                router.get(
                                    route('produk.index'),
                                    {},
                                    { preserveState: true, replace: true },
                                );
                            }}
                            className={btnSecondary}
                        >
                            Reset
                        </button>
                    )}
                </form>

                <button type="button" onClick={openCreate} className={btnPrimary}>
                    Tambah Produk
                </button>
            </div>

            <div className="overflow-hidden rounded-lg border border-slate-200 bg-white">
                <div className="overflow-x-auto">
                    <table className="w-full text-left text-sm">
                        <thead>
                            <tr className="border-b border-slate-200 text-slate-500">
                                <th className="px-5 py-3 font-medium">Nama</th>
                                <th className="px-5 py-3 font-medium">SKU</th>
                                <th className="px-5 py-3 font-medium">
                                    Kategori
                                </th>
                                <th className="px-5 py-3 font-medium">
                                    Satuan
                                </th>
                                <th className="px-5 py-3 font-medium">
                                    Harga Beli
                                </th>
                                <th className="px-5 py-3 font-medium">
                                    Harga Jual
                                </th>
                                <th className="px-5 py-3 font-medium">Stok</th>
                                <th className="px-5 py-3 font-medium">
                                    Status
                                </th>
                                <th className="px-5 py-3 font-medium">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            {products.data.length === 0 && (
                                <tr>
                                    <td
                                        colSpan="9"
                                        className="px-5 py-6 text-center text-slate-500"
                                    >
                                        Belum ada produk.
                                    </td>
                                </tr>
                            )}
                            {products.data.map((product) => {
                                const lowStock =
                                    product.stock <= product.min_stock;

                                return (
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
                                        <td className="px-5 py-3 text-slate-600">
                                            {product.category?.name || '-'}
                                        </td>
                                        <td className="px-5 py-3 text-slate-600">
                                            {product.unit
                                                ? `${product.unit.name} (${product.unit.symbol})`
                                                : '-'}
                                        </td>
                                        <td className="px-5 py-3 text-slate-600">
                                            {formatRupiah(
                                                product.purchase_price,
                                            )}
                                        </td>
                                        <td className="px-5 py-3 font-medium text-[#15803D]">
                                            {formatRupiah(
                                                product.selling_price,
                                            )}
                                        </td>
                                        <td className="px-5 py-3">
                                            <span
                                                className={
                                                    lowStock
                                                        ? 'font-semibold text-[#DC2626]'
                                                        : 'text-slate-600'
                                                }
                                            >
                                                {product.stock}
                                            </span>
                                            {lowStock && (
                                                <span className="ml-2 rounded bg-red-50 px-2 py-1 text-xs font-semibold text-[#DC2626]">
                                                    Menipis
                                                </span>
                                            )}
                                        </td>
                                        <td className="px-5 py-3">
                                            {product.is_active ? (
                                                <span className="font-medium text-[#15803D]">
                                                    Aktif
                                                </span>
                                            ) : (
                                                <span className="font-medium text-slate-400">
                                                    Tidak aktif
                                                </span>
                                            )}
                                        </td>
                                        <td className="px-5 py-3">
                                            <div className="flex gap-2">
                                                <button
                                                    type="button"
                                                    onClick={() =>
                                                        openEdit(product)
                                                    }
                                                    className="inline-flex min-h-[44px] items-center rounded-md border border-slate-300 bg-white px-3 text-sm font-medium text-[#0F172A] hover:bg-slate-50"
                                                >
                                                    Ubah
                                                </button>
                                                <button
                                                    type="button"
                                                    onClick={() =>
                                                        setDeleting(product)
                                                    }
                                                    className="inline-flex min-h-[44px] items-center rounded-md border border-red-200 bg-white px-3 text-sm font-medium text-[#DC2626] hover:bg-red-50"
                                                >
                                                    Hapus
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                );
                            })}
                        </tbody>
                    </table>
                </div>
            </div>

            <Pagination
                links={products.links}
                from={products.from}
                to={products.to}
                total={products.total}
            />

            {/* Modal tambah / ubah */}
            <Modal show={showForm} onClose={closeForm} maxWidth="2xl">
                <form onSubmit={submitForm} className="p-6">
                    <h3 className="text-lg font-semibold text-[#0F172A]">
                        {editing ? 'Ubah Produk' : 'Tambah Produk'}
                    </h3>

                    <div className="mt-5 grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div>
                            <label
                                htmlFor="category_id"
                                className="block text-sm font-medium text-slate-700"
                            >
                                Kategori
                            </label>
                            <select
                                id="category_id"
                                value={data.category_id}
                                onChange={(e) =>
                                    setData('category_id', e.target.value)
                                }
                                className={inputClass}
                            >
                                <option value="">Pilih kategori</option>
                                {categories.map((category) => (
                                    <option
                                        key={category.id}
                                        value={category.id}
                                    >
                                        {category.name}
                                    </option>
                                ))}
                            </select>
                            <InputError
                                message={errors.category_id}
                                className="mt-2"
                            />
                        </div>

                        <div>
                            <label
                                htmlFor="unit_id"
                                className="block text-sm font-medium text-slate-700"
                            >
                                Satuan
                            </label>
                            <select
                                id="unit_id"
                                value={data.unit_id}
                                onChange={(e) =>
                                    setData('unit_id', e.target.value)
                                }
                                className={inputClass}
                            >
                                <option value="">Pilih satuan</option>
                                {units.map((unit) => (
                                    <option key={unit.id} value={unit.id}>
                                        {unit.name} ({unit.symbol})
                                    </option>
                                ))}
                            </select>
                            <InputError
                                message={errors.unit_id}
                                className="mt-2"
                            />
                        </div>

                        <div>
                            <label
                                htmlFor="name"
                                className="block text-sm font-medium text-slate-700"
                            >
                                Nama
                            </label>
                            <input
                                id="name"
                                type="text"
                                value={data.name}
                                onChange={(e) =>
                                    setData('name', e.target.value)
                                }
                                className={inputClass}
                            />
                            <InputError
                                message={errors.name}
                                className="mt-2"
                            />
                        </div>

                        <div>
                            <label
                                htmlFor="sku"
                                className="block text-sm font-medium text-slate-700"
                            >
                                SKU
                            </label>
                            <input
                                id="sku"
                                type="text"
                                value={data.sku}
                                onChange={(e) =>
                                    setData('sku', e.target.value)
                                }
                                className={inputClass}
                            />
                            <InputError message={errors.sku} className="mt-2" />
                        </div>

                        <div>
                            <label
                                htmlFor="barcode"
                                className="block text-sm font-medium text-slate-700"
                            >
                                Barcode
                            </label>
                            <input
                                id="barcode"
                                type="text"
                                value={data.barcode}
                                onChange={(e) =>
                                    setData('barcode', e.target.value)
                                }
                                className={inputClass}
                            />
                            <InputError
                                message={errors.barcode}
                                className="mt-2"
                            />
                        </div>

                        <div>
                            <label
                                htmlFor="purchase_price"
                                className="block text-sm font-medium text-slate-700"
                            >
                                Harga Beli (Rp)
                            </label>
                            <input
                                id="purchase_price"
                                type="number"
                                min="0"
                                step="0.01"
                                value={data.purchase_price}
                                onChange={(e) =>
                                    setData('purchase_price', e.target.value)
                                }
                                className={inputClass}
                            />
                            <InputError
                                message={errors.purchase_price}
                                className="mt-2"
                            />
                        </div>

                        <div>
                            <label
                                htmlFor="selling_price"
                                className="block text-sm font-medium text-slate-700"
                            >
                                Harga Jual (Rp)
                            </label>
                            <input
                                id="selling_price"
                                type="number"
                                min="0"
                                step="0.01"
                                value={data.selling_price}
                                onChange={(e) =>
                                    setData('selling_price', e.target.value)
                                }
                                className={inputClass}
                            />
                            <InputError
                                message={errors.selling_price}
                                className="mt-2"
                            />
                        </div>

                        <div>
                            <label
                                htmlFor="stock"
                                className="block text-sm font-medium text-slate-700"
                            >
                                Stok
                            </label>
                            <input
                                id="stock"
                                type="number"
                                min="0"
                                step="1"
                                value={data.stock}
                                onChange={(e) =>
                                    setData('stock', e.target.value)
                                }
                                className={inputClass}
                            />
                            <InputError
                                message={errors.stock}
                                className="mt-2"
                            />
                        </div>

                        <div>
                            <label
                                htmlFor="min_stock"
                                className="block text-sm font-medium text-slate-700"
                            >
                                Stok Minimum
                            </label>
                            <input
                                id="min_stock"
                                type="number"
                                min="0"
                                step="1"
                                value={data.min_stock}
                                onChange={(e) =>
                                    setData('min_stock', e.target.value)
                                }
                                className={inputClass}
                            />
                            <InputError
                                message={errors.min_stock}
                                className="mt-2"
                            />
                        </div>
                    </div>

                    <div className="mt-4">
                        <label
                            htmlFor="description"
                            className="block text-sm font-medium text-slate-700"
                        >
                            Deskripsi
                        </label>
                        <textarea
                            id="description"
                            value={data.description}
                            onChange={(e) =>
                                setData('description', e.target.value)
                            }
                            rows="3"
                            className={inputClass}
                        />
                        <InputError
                            message={errors.description}
                            className="mt-2"
                        />
                    </div>

                    <div className="mt-4">
                        <label className="flex min-h-[44px] items-center gap-2">
                            <input
                                type="checkbox"
                                checked={data.is_active}
                                onChange={(e) =>
                                    setData('is_active', e.target.checked)
                                }
                                className="h-5 w-5 rounded border-slate-300 accent-[#DC2626]"
                            />
                            <span className="text-sm font-medium text-slate-700">
                                Aktif
                            </span>
                        </label>
                        <InputError
                            message={errors.is_active}
                            className="mt-2"
                        />
                    </div>

                    <div className="mt-6 flex justify-end gap-2">
                        <button
                            type="button"
                            onClick={closeForm}
                            className={btnSecondary}
                        >
                            Batal
                        </button>
                        <button
                            type="submit"
                            disabled={processing}
                            className={btnPrimary}
                        >
                            Simpan
                        </button>
                    </div>
                </form>
            </Modal>

            {/* Modal konfirmasi hapus */}
            <Modal
                show={deleting !== null}
                onClose={() => setDeleting(null)}
                maxWidth="md"
            >
                <div className="p-6">
                    <h3 className="text-lg font-semibold text-[#0F172A]">
                        Hapus produk?
                    </h3>
                    <p className="mt-2 text-sm text-slate-600">
                        Produk &ldquo;{deleting?.name}&rdquo; akan dihapus.
                        Tindakan ini tidak bisa dibatalkan.
                    </p>
                    <div className="mt-6 flex justify-end gap-2">
                        <button
                            type="button"
                            onClick={() => setDeleting(null)}
                            className={btnSecondary}
                        >
                            Batal
                        </button>
                        <button
                            type="button"
                            onClick={confirmDelete}
                            className={btnDanger}
                        >
                            Hapus
                        </button>
                    </div>
                </div>
            </Modal>
        </AuthenticatedLayout>
    );
}
