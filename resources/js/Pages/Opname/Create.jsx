import InputError from '@/Components/InputError';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, Link, useForm } from '@inertiajs/react';
import { useState } from 'react';

const inputClass =
    'mt-1 block w-full min-h-[44px] rounded-md border-slate-300 shadow-sm focus:border-[#DC2626] focus:ring-[#DC2626] text-[#0F172A]';

const btnPrimary =
    'inline-flex min-h-[44px] items-center justify-center rounded-md bg-[#DC2626] px-5 py-2 text-sm font-semibold text-white hover:bg-red-700 focus:outline-none focus:ring-2 focus:ring-[#DC2626] focus:ring-offset-2 disabled:opacity-50';

const btnSecondary =
    'inline-flex min-h-[44px] items-center justify-center rounded-md border border-slate-300 bg-white px-5 py-2 text-sm font-semibold text-[#0F172A] hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-slate-400 focus:ring-offset-2';

export default function OpnameCreate({ warehouses, products }) {
    const [search, setSearch] = useState('');
    const { data, setData, post, processing, errors } = useForm({
        warehouse_id: '',
        product_ids: [],
        notes: '',
    });

    const toggleProduct = (productId) => {
        const ids = data.product_ids.includes(productId)
            ? data.product_ids.filter((id) => id !== productId)
            : [...data.product_ids, productId];

        setData('product_ids', ids);
    };

    const submit = (e) => {
        e.preventDefault();
        post(route('opname.store'));
    };

    const shownProducts = products.filter((product) =>
        product.name.toLowerCase().includes(search.toLowerCase()) ||
        product.sku.toLowerCase().includes(search.toLowerCase()),
    );

    return (
        <AuthenticatedLayout
            header={
                <h2 className="text-xl font-semibold leading-tight text-[#0F172A]">
                    Buat Opname Stok
                </h2>
            }
        >
            <Head title="Buat Opname Stok" />

            <form
                onSubmit={submit}
                className="rounded-lg border border-slate-200 bg-white p-6"
            >
                <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label
                            htmlFor="warehouse_id"
                            className="block text-sm font-medium text-slate-700"
                        >
                            Gudang yang dihitung
                        </label>
                        <select
                            id="warehouse_id"
                            value={data.warehouse_id}
                            onChange={(e) =>
                                setData('warehouse_id', e.target.value)
                            }
                            className={inputClass}
                        >
                            <option value="">Pilih gudang</option>
                            {warehouses.map((warehouse) => (
                                <option key={warehouse.id} value={warehouse.id}>
                                    {warehouse.name}
                                </option>
                            ))}
                        </select>
                        <InputError
                            message={errors.warehouse_id}
                            className="mt-2"
                        />
                    </div>

                    <div>
                        <label
                            htmlFor="notes"
                            className="block text-sm font-medium text-slate-700"
                        >
                            Catatan
                        </label>
                        <input
                            id="notes"
                            type="text"
                            value={data.notes}
                            onChange={(e) => setData('notes', e.target.value)}
                            placeholder="Mis. opname mingguan gudang utama"
                            className={inputClass}
                        />
                        <InputError message={errors.notes} className="mt-2" />
                    </div>
                </div>

                <h3 className="mt-6 text-base font-semibold text-[#0F172A]">
                    Produk yang dihitung ({data.product_ids.length} dipilih)
                </h3>

                <div className="mt-3">
                    <input
                        type="search"
                        value={search}
                        onChange={(e) => setSearch(e.target.value)}
                        placeholder="Cari produk"
                        className="min-h-[44px] w-full rounded-md border-slate-300 shadow-sm focus:border-[#DC2626] focus:ring-[#DC2626] text-[#0F172A] sm:w-72"
                    />
                </div>

                <div className="mt-3 max-h-96 divide-y divide-slate-100 overflow-y-auto rounded-lg border border-slate-200">
                    {shownProducts.length === 0 && (
                        <p className="px-5 py-6 text-center text-sm text-slate-500">
                            Tidak ada produk yang cocok.
                        </p>
                    )}
                    {shownProducts.map((product) => (
                        <label
                            key={product.id}
                            className="flex min-h-[44px] cursor-pointer items-center gap-3 px-5 py-3 hover:bg-slate-50"
                        >
                            <input
                                type="checkbox"
                                checked={data.product_ids.includes(product.id)}
                                onChange={() => toggleProduct(product.id)}
                                className="h-5 w-5 rounded border-slate-300 accent-[#DC2626]"
                            />
                            <span className="text-sm font-medium text-[#0F172A]">
                                {product.name}
                            </span>
                            <span className="text-sm text-slate-500">
                                {product.sku}
                            </span>
                        </label>
                    ))}
                </div>

                <InputError message={errors.product_ids} className="mt-2" />

                <p className="mt-4 text-sm text-slate-500">
                    Stok tercatat tiap produk disalin dari gudang saat opname
                    dibuat. Hasil hitung diisi di halaman detail, lalu opname
                    diselesaikan untuk menyesuaikan stok.
                </p>

                <div className="mt-6 flex justify-end gap-2">
                    <Link href={route('opname.index')} className={btnSecondary}>
                        Batal
                    </Link>
                    <button
                        type="submit"
                        disabled={processing || data.product_ids.length === 0}
                        className={btnPrimary}
                    >
                        Buat Opname
                    </button>
                </div>
            </form>
        </AuthenticatedLayout>
    );
}
