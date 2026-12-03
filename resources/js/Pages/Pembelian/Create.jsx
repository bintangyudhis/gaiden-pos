import InputError from '@/Components/InputError';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, Link, useForm } from '@inertiajs/react';

const inputClass =
    'mt-1 block w-full min-h-[44px] rounded-md border-slate-300 shadow-sm focus:border-[#DC2626] focus:ring-[#DC2626] text-[#0F172A]';

const btnPrimary =
    'inline-flex min-h-[44px] items-center justify-center rounded-md bg-[#DC2626] px-5 py-2 text-sm font-semibold text-white hover:bg-red-700 focus:outline-none focus:ring-2 focus:ring-[#DC2626] focus:ring-offset-2 disabled:opacity-50';

const btnSecondary =
    'inline-flex min-h-[44px] items-center justify-center rounded-md border border-slate-300 bg-white px-5 py-2 text-sm font-semibold text-[#0F172A] hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-slate-400 focus:ring-offset-2';

const formatRupiah = (value) =>
    'Rp' + Number(value || 0).toLocaleString('id-ID');

export default function PembelianCreate({ suppliers, warehouses, products }) {
    const { data, setData, post, processing, errors } = useForm({
        supplier_id: '',
        warehouse_id: '',
        purchase_date: new Date().toISOString().slice(0, 10),
        due_date: '',
        discount_amount: 0,
        tax_percent: 0,
        items: [{ product_id: '', qty: 1, purchase_price: 0, discount_amount: 0 }],
        notes: '',
    });

    const productById = (id) => products.find((p) => String(p.id) === String(id));

    const setItem = (index, field, value) => {
        const items = [...data.items];
        const next = { ...items[index], [field]: value };

        if (field === 'product_id') {
            const product = productById(value);
            next.purchase_price = product ? Number(product.purchase_price) : 0;
        }

        items[index] = next;
        setData('items', items);
    };

    const addItem = () => {
        setData('items', [
            ...data.items,
            { product_id: '', qty: 1, purchase_price: 0, discount_amount: 0 },
        ]);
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

    const subtotal = data.items.reduce(
        (sum, item) =>
            sum +
            Number(item.purchase_price || 0) * Number(item.qty || 0) -
            Number(item.discount_amount || 0),
        0,
    );
    const discount = Number(data.discount_amount || 0);
    const tax = Math.round(
        (Math.max(subtotal - discount, 0) * Number(data.tax_percent || 0)) / 100,
    );
    const total = Math.max(subtotal - discount, 0) + tax;

    const submit = (e) => {
        e.preventDefault();
        post(route('pembelian.store'));
    };

    return (
        <AuthenticatedLayout
            header={
                <h2 className="text-xl font-semibold leading-tight text-[#0F172A]">
                    Buat PO Pembelian
                </h2>
            }
        >
            <Head title="Buat PO Pembelian" />

            <form
                onSubmit={submit}
                className="rounded-lg border border-slate-200 bg-white p-6"
            >
                <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label
                            htmlFor="supplier_id"
                            className="block text-sm font-medium text-slate-700"
                        >
                            Pemasok
                        </label>
                        <select
                            id="supplier_id"
                            value={data.supplier_id}
                            onChange={(e) =>
                                setData('supplier_id', e.target.value)
                            }
                            className={inputClass}
                        >
                            <option value="">Pilih pemasok</option>
                            {suppliers.map((supplier) => (
                                <option key={supplier.id} value={supplier.id}>
                                    {supplier.name}
                                </option>
                            ))}
                        </select>
                        <InputError
                            message={errors.supplier_id}
                            className="mt-2"
                        />
                    </div>

                    <div>
                        <label
                            htmlFor="warehouse_id"
                            className="block text-sm font-medium text-slate-700"
                        >
                            Gudang tujuan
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
                            htmlFor="purchase_date"
                            className="block text-sm font-medium text-slate-700"
                        >
                            Tanggal PO
                        </label>
                        <input
                            id="purchase_date"
                            type="date"
                            value={data.purchase_date}
                            onChange={(e) =>
                                setData('purchase_date', e.target.value)
                            }
                            className={inputClass}
                        />
                        <InputError
                            message={errors.purchase_date}
                            className="mt-2"
                        />
                    </div>

                    <div>
                        <label
                            htmlFor="due_date"
                            className="block text-sm font-medium text-slate-700"
                        >
                            Jatuh tempo bayar (opsional)
                        </label>
                        <input
                            id="due_date"
                            type="date"
                            value={data.due_date}
                            onChange={(e) =>
                                setData('due_date', e.target.value)
                            }
                            className={inputClass}
                        />
                        <InputError
                            message={errors.due_date}
                            className="mt-2"
                        />
                    </div>

                    <div>
                        <label
                            htmlFor="tax_percent"
                            className="block text-sm font-medium text-slate-700"
                        >
                            Pajak
                        </label>
                        <select
                            id="tax_percent"
                            value={data.tax_percent}
                            onChange={(e) =>
                                setData(
                                    'tax_percent',
                                    Number(e.target.value),
                                )
                            }
                            className={inputClass}
                        >
                            <option value={0}>Tanpa pajak</option>
                            <option value={11}>PPN 11%</option>
                        </select>
                        <InputError
                            message={errors.tax_percent}
                            className="mt-2"
                        />
                    </div>

                    <div>
                        <label
                            htmlFor="discount_amount"
                            className="block text-sm font-medium text-slate-700"
                        >
                            Diskon global (Rp)
                        </label>
                        <input
                            id="discount_amount"
                            type="number"
                            min="0"
                            value={data.discount_amount}
                            onChange={(e) =>
                                setData(
                                    'discount_amount',
                                    Number(e.target.value || 0),
                                )
                            }
                            className={inputClass}
                        />
                        <InputError
                            message={errors.discount_amount}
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
                        placeholder="Mis. PO restock mingguan"
                        className={inputClass}
                    />
                    <InputError message={errors.notes} className="mt-2" />
                </div>

                <h3 className="mt-6 text-base font-semibold text-[#0F172A]">
                    Barang yang dipesan
                </h3>

                <div className="mt-3 space-y-3">
                    {data.items.map((item, index) => (
                        <div
                            key={index}
                            className="flex flex-col gap-2 rounded-md border border-slate-200 p-3 sm:flex-row sm:items-end"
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

                            <div className="sm:w-24">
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

                            <div className="sm:w-36">
                                <label
                                    htmlFor={`price-${index}`}
                                    className="block text-sm font-medium text-slate-700"
                                >
                                    Harga beli (Rp)
                                </label>
                                <input
                                    id={`price-${index}`}
                                    type="number"
                                    min="0"
                                    value={item.purchase_price}
                                    onChange={(e) =>
                                        setItem(
                                            index,
                                            'purchase_price',
                                            Number(e.target.value || 0),
                                        )
                                    }
                                    className={inputClass}
                                />
                            </div>

                            <div className="sm:w-32">
                                <label
                                    htmlFor={`discount-${index}`}
                                    className="block text-sm font-medium text-slate-700"
                                >
                                    Diskon (Rp)
                                </label>
                                <input
                                    id={`discount-${index}`}
                                    type="number"
                                    min="0"
                                    value={item.discount_amount}
                                    onChange={(e) =>
                                        setItem(
                                            index,
                                            'discount_amount',
                                            Number(e.target.value || 0),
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

                <div className="mt-6 space-y-1 rounded-md bg-slate-50 p-4 text-sm">
                    <div className="flex justify-between gap-4">
                        <span className="text-slate-500">Subtotal</span>
                        <span className="font-medium text-[#0F172A]">
                            {formatRupiah(subtotal)}
                        </span>
                    </div>
                    <div className="flex justify-between gap-4">
                        <span className="text-slate-500">Diskon</span>
                        <span className="font-medium text-[#0F172A]">
                            -{formatRupiah(discount)}
                        </span>
                    </div>
                    <div className="flex justify-between gap-4">
                        <span className="text-slate-500">Pajak</span>
                        <span className="font-medium text-[#0F172A]">
                            {formatRupiah(tax)}
                        </span>
                    </div>
                    <div className="flex justify-between gap-4 border-t border-slate-200 pt-2">
                        <span className="font-semibold text-slate-700">
                            Total PO
                        </span>
                        <span className="font-semibold text-[#0F172A]">
                            {formatRupiah(total)}
                        </span>
                    </div>
                </div>

                <p className="mt-4 text-sm text-slate-500">
                    PO dibuat sebagai draf. Stok baru masuk gudang setelah
                    barang diterima, dan hutang ke pemasok tercatat sebesar
                    total PO sampai dibayar lunas.
                </p>

                <div className="mt-6 flex justify-end gap-2">
                    <Link href={route('pembelian.index')} className={btnSecondary}>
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
