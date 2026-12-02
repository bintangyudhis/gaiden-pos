import InputError from '@/Components/InputError';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, Link, useForm } from '@inertiajs/react';

const inputClass =
    'mt-1 block w-full min-h-[44px] rounded-md border-slate-300 shadow-sm focus:border-[#DC2626] focus:ring-[#DC2626] text-[#0F172A]';

const btnPrimary =
    'inline-flex min-h-[44px] items-center justify-center rounded-md bg-[#DC2626] px-5 py-2 text-sm font-semibold text-white hover:bg-red-700 focus:outline-none focus:ring-2 focus:ring-[#DC2626] focus:ring-offset-2 disabled:opacity-50';

const btnSecondary =
    'inline-flex min-h-[44px] items-center justify-center rounded-md border border-slate-300 bg-white px-5 py-2 text-sm font-semibold text-[#0F172A] hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-slate-400 focus:ring-offset-2';

export default function TransferCreate({ warehouses, products }) {
    const { data, setData, post, processing, errors } = useForm({
        from_warehouse_id: '',
        to_warehouse_id: '',
        items: [{ product_id: '', qty: 1 }],
        notes: '',
    });

    const setItem = (index, field, value) => {
        const items = [...data.items];
        items[index] = { ...items[index], [field]: value };
        setData('items', items);
    };

    const addItem = () => {
        setData('items', [...data.items, { product_id: '', qty: 1 }]);
    };

    const removeItem = (index) => {
        if (data.items.length === 1) {
            return;
        }

        setData(
            'items',
            data.items.filter((_, i) => i !== index),
        );
    };

    const submit = (e) => {
        e.preventDefault();
        post(route('transfer.store'));
    };

    return (
        <AuthenticatedLayout
            header={
                <h2 className="text-xl font-semibold leading-tight text-[#0F172A]">
                    Buat Transfer Stok
                </h2>
            }
        >
            <Head title="Buat Transfer Stok" />

            <form
                onSubmit={submit}
                className="rounded-lg border border-slate-200 bg-white p-6"
            >
                <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label
                            htmlFor="from_warehouse_id"
                            className="block text-sm font-medium text-slate-700"
                        >
                            Gudang asal
                        </label>
                        <select
                            id="from_warehouse_id"
                            value={data.from_warehouse_id}
                            onChange={(e) =>
                                setData('from_warehouse_id', e.target.value)
                            }
                            className={inputClass}
                        >
                            <option value="">Pilih gudang asal</option>
                            {warehouses.map((warehouse) => (
                                <option key={warehouse.id} value={warehouse.id}>
                                    {warehouse.name}
                                </option>
                            ))}
                        </select>
                        <InputError
                            message={errors.from_warehouse_id}
                            className="mt-2"
                        />
                    </div>

                    <div>
                        <label
                            htmlFor="to_warehouse_id"
                            className="block text-sm font-medium text-slate-700"
                        >
                            Gudang tujuan
                        </label>
                        <select
                            id="to_warehouse_id"
                            value={data.to_warehouse_id}
                            onChange={(e) =>
                                setData('to_warehouse_id', e.target.value)
                            }
                            className={inputClass}
                        >
                            <option value="">Pilih gudang tujuan</option>
                            {warehouses.map((warehouse) => (
                                <option key={warehouse.id} value={warehouse.id}>
                                    {warehouse.name}
                                </option>
                            ))}
                        </select>
                        <InputError
                            message={errors.to_warehouse_id}
                            className="mt-2"
                        />
                    </div>
                </div>

                <div className="mt-4">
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
                        placeholder="Mis. restock gudang cabang"
                        className={inputClass}
                    />
                    <InputError message={errors.notes} className="mt-2" />
                </div>

                <h3 className="mt-6 text-base font-semibold text-[#0F172A]">
                    Barang yang dipindah
                </h3>

                <div className="mt-3 space-y-3">
                    {data.items.map((item, index) => (
                        <div
                            key={index}
                            className="flex flex-col gap-2 sm:flex-row sm:items-end"
                        >
                            <div className="flex-1">
                                <label
                                    htmlFor={`product-${index}`}
                                    className="block text-sm font-medium text-slate-700"
                                >
                                    Produk
                                </label>
                                <select
                                    id={`product-${index}`}
                                    value={item.product_id}
                                    onChange={(e) =>
                                        setItem(
                                            index,
                                            'product_id',
                                            e.target.value,
                                        )
                                    }
                                    className={inputClass}
                                >
                                    <option value="">Pilih produk</option>
                                    {products.map((product) => (
                                        <option
                                            key={product.id}
                                            value={product.id}
                                        >
                                            {product.name} ({product.sku})
                                        </option>
                                    ))}
                                </select>
                            </div>

                            <div className="sm:w-32">
                                <label
                                    htmlFor={`qty-${index}`}
                                    className="block text-sm font-medium text-slate-700"
                                >
                                    Jumlah
                                </label>
                                <input
                                    id={`qty-${index}`}
                                    type="number"
                                    min="1"
                                    value={item.qty}
                                    onChange={(e) =>
                                        setItem(
                                            index,
                                            'qty',
                                            parseInt(e.target.value || '0', 10),
                                        )
                                    }
                                    className={inputClass}
                                />
                            </div>

                            <button
                                type="button"
                                onClick={() => removeItem(index)}
                                disabled={data.items.length === 1}
                                className="inline-flex min-h-[44px] items-center justify-center rounded-md border border-red-200 bg-white px-3 text-sm font-medium text-[#DC2626] hover:bg-red-50 disabled:opacity-50"
                            >
                                Hapus
                            </button>
                        </div>
                    ))}
                </div>

                <InputError message={errors.items} className="mt-2" />

                <div className="mt-4">
                    <button
                        type="button"
                        onClick={addItem}
                        className={btnSecondary}
                    >
                        Tambah Barang
                    </button>
                </div>

                <p className="mt-4 text-sm text-slate-500">
                    Transfer dibuat sebagai draf. Stok baru berkurang dari
                    gudang asal setelah transfer dikirim, dan baru masuk
                    gudang tujuan setelah transfer diterima.
                </p>

                <div className="mt-6 flex justify-end gap-2">
                    <Link href={route('transfer.index')} className={btnSecondary}>
                        Batal
                    </Link>
                    <button
                        type="submit"
                        disabled={processing}
                        className={btnPrimary}
                    >
                        Simpan Draf
                    </button>
                </div>
            </form>
        </AuthenticatedLayout>
    );
}
