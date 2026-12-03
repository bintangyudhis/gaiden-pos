import InputError from '@/Components/InputError';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, Link, useForm } from '@inertiajs/react';

const inputClass =
    'mt-1 block w-full min-h-[44px] rounded-md border-slate-300 shadow-sm focus:border-[#DC2626] focus:ring-[#DC2626] text-[#0F172A]';

const btnPrimary =
    'inline-flex min-h-[44px] items-center justify-center rounded-md bg-[#DC2626] px-5 py-2 text-sm font-semibold text-white hover:bg-red-700 focus:outline-none focus:ring-2 focus:ring-[#DC2626] focus:ring-offset-2 disabled:opacity-50';

const btnSecondary =
    'inline-flex min-h-[44px] items-center justify-center rounded-md border border-slate-300 bg-white px-5 py-2 text-sm font-semibold text-[#0F172A] hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-slate-400 focus:ring-offset-2';

export default function PenerimaanCreate({ purchase }) {
    const openItems = purchase.items.filter(
        (item) => item.qty_received < item.qty_ordered,
    );

    const { data, setData, post, processing, errors } = useForm({
        items: openItems.map((item) => ({
            purchase_item_id: item.id,
            qty: item.qty_ordered - item.qty_received,
        })),
        notes: '',
    });

    const setItemQty = (index, value) => {
        const items = [...data.items];
        items[index] = { ...items[index], qty: value };
        setData('items', items);
    };

    const submit = (e) => {
        e.preventDefault();
        post(route('penerimaan.store', purchase.id));
    };

    return (
        <AuthenticatedLayout
            header={
                <h2 className="text-xl font-semibold leading-tight text-[#0F172A]">
                    Terima Barang {purchase.number}
                </h2>
            }
        >
            <Head title={`Terima Barang ${purchase.number}`} />

            <div className="mb-5 rounded-lg border border-slate-200 bg-white p-5 text-sm">
                <dl className="space-y-2">
                    <div className="flex justify-between gap-4">
                        <dt className="text-slate-500">Pemasok</dt>
                        <dd className="font-medium text-[#0F172A]">
                            {purchase.supplier?.name || '-'}
                        </dd>
                    </div>
                    <div className="flex justify-between gap-4">
                        <dt className="text-slate-500">Gudang tujuan</dt>
                        <dd className="font-medium text-[#0F172A]">
                            {purchase.warehouse?.name || '-'}
                        </dd>
                    </div>
                </dl>
            </div>

            <form
                onSubmit={submit}
                className="rounded-lg border border-slate-200 bg-white p-6"
            >
                <h3 className="text-base font-semibold text-[#0F172A]">
                    Barang yang diterima
                </h3>

                <div className="mt-3 space-y-3">
                    {openItems.map((item, index) => (
                        <div
                            key={item.id}
                            className="flex flex-col gap-2 rounded-md border border-slate-200 p-3 sm:flex-row sm:items-end"
                        >
                            <div className="flex-1">
                                <p className="text-sm font-medium text-[#0F172A]">
                                    {item.product?.name || '-'}
                                </p>
                                <p className="text-sm text-slate-500">
                                    {item.product?.sku || '-'} &middot; dipesan{' '}
                                    {item.qty_ordered}, sudah diterima{' '}
                                    {item.qty_received}, sisa{' '}
                                    {item.qty_ordered - item.qty_received}
                                </p>
                            </div>

                            <div className="sm:w-32">
                                <label
                                    htmlFor={`qty-${index}`}
                                    className="block text-sm font-medium text-slate-700"
                                >
                                    Jumlah diterima
                                </label>
                                <input
                                    id={`qty-${index}`}
                                    type="number"
                                    min="1"
                                    max={
                                        item.qty_ordered - item.qty_received
                                    }
                                    value={data.items[index]?.qty ?? 0}
                                    onChange={(e) =>
                                        setItemQty(
                                            index,
                                            parseInt(
                                                e.target.value || '0',
                                                10,
                                            ),
                                        )
                                    }
                                    className={inputClass}
                                />
                            </div>
                        </div>
                    ))}
                </div>

                <InputError message={errors.items} className="mt-2" />

                <div className="mt-4">
                    <label
                        htmlFor="notes"
                        className="block text-sm font-medium text-slate-700"
                    >
                        Catatan penerimaan
                    </label>
                    <input
                        id="notes"
                        type="text"
                        value={data.notes}
                        onChange={(e) => setData('notes', e.target.value)}
                        placeholder="Mis. barang dicek, kondisi baik"
                        className={inputClass}
                    />
                    <InputError message={errors.notes} className="mt-2" />
                </div>

                <p className="mt-4 text-sm text-slate-500">
                    Barang yang diterima langsung masuk stok{' '}
                    {purchase.warehouse?.name || 'gudang tujuan'} dan tercatat
                    sebagai mutasi pembelian. Penerimaan sebagian boleh
                    dilakukan berulang sampai semua barang terpenuhi.
                </p>

                <div className="mt-6 flex justify-end gap-2">
                    <Link
                        href={route('pembelian.show', purchase.id)}
                        className={btnSecondary}
                    >
                        Batal
                    </Link>
                    <button
                        type="submit"
                        disabled={processing}
                        className={btnPrimary}
                    >
                        Simpan Penerimaan
                    </button>
                </div>
            </form>
        </AuthenticatedLayout>
    );
}
