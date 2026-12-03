import InputError from '@/Components/InputError';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, Link, router, useForm } from '@inertiajs/react';

const btnPrimary =
    'inline-flex min-h-[44px] items-center justify-center rounded-md bg-[#DC2626] px-5 py-2 text-sm font-semibold text-white hover:bg-red-700 focus:outline-none focus:ring-2 focus:ring-[#DC2626] focus:ring-offset-2 disabled:opacity-50';

const btnSecondary =
    'inline-flex min-h-[44px] items-center justify-center rounded-md border border-slate-300 bg-white px-5 py-2 text-sm font-semibold text-[#0F172A] hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-slate-400 focus:ring-offset-2';

const inputClass =
    'mt-1 block w-full min-h-[44px] rounded-md border-slate-300 shadow-sm focus:border-[#DC2626] focus:ring-[#DC2626] text-[#0F172A]';

const formatRupiah = (value) =>
    'Rp' + Number(value || 0).toLocaleString('id-ID');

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

const formatDateOnly = (value) => {
    if (!value) {
        return '-';
    }

    return new Date(value).toLocaleDateString('id-ID', {
        day: '2-digit',
        month: 'short',
        year: 'numeric',
    });
};

export default function PembelianShow({ purchase, statuses, paymentMethods }) {
    const remaining =
        Number(purchase.total) - Number(purchase.paid_amount);
    const isPaid = remaining <= 0 && Number(purchase.total) > 0;

    const payForm = useForm({
        payment_date: new Date().toISOString().slice(0, 10),
        amount: '',
        method: 'transfer',
        reference: '',
        notes: '',
    });

    const postAction = (action) => {
        router.post(route(`pembelian.${action}`, purchase.id));
    };

    const submitPayment = (e) => {
        e.preventDefault();
        payForm.post(route('pembelian.bayar', purchase.id), {
            onSuccess: () => payForm.reset('amount', 'reference', 'notes'),
        });
    };

    return (
        <AuthenticatedLayout
            header={
                <h2 className="text-xl font-semibold leading-tight text-[#0F172A]">
                    PO {purchase.number}
                </h2>
            }
        >
            <Head title={`PO ${purchase.number}`} />

            <div className="mb-5 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <Link href={route('pembelian.index')} className={btnSecondary}>
                    Kembali ke Daftar
                </Link>

                <div className="flex flex-wrap gap-2">
                    {purchase.status === 'draft' && (
                        <>
                            <button
                                type="button"
                                onClick={() => postAction('order')}
                                className={btnPrimary}
                            >
                                Pesan ke Pemasok
                            </button>
                            <button
                                type="button"
                                onClick={() => postAction('cancel')}
                                className={btnSecondary}
                            >
                                Batalkan
                            </button>
                        </>
                    )}
                    {purchase.status === 'dipesan' && (
                        <button
                            type="button"
                            onClick={() => postAction('cancel')}
                            className={btnSecondary}
                        >
                            Batalkan
                        </button>
                    )}
                    {(purchase.status === 'dipesan' ||
                        purchase.status === 'diterima_sebagian') && (
                        <Link
                            href={route('penerimaan.create', purchase.id)}
                            className={btnPrimary}
                        >
                            Terima Barang
                        </Link>
                    )}
                </div>
            </div>

            <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div className="rounded-lg border border-slate-200 bg-white p-5">
                    <dl className="space-y-2 text-sm">
                        <div className="flex justify-between gap-4">
                            <dt className="text-slate-500">Status</dt>
                            <dd className="font-medium text-[#0F172A]">
                                {statuses[purchase.status] || purchase.status}
                            </dd>
                        </div>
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
                        <div className="flex justify-between gap-4">
                            <dt className="text-slate-500">Tanggal PO</dt>
                            <dd className="font-medium text-[#0F172A]">
                                {formatDateOnly(purchase.purchase_date)}
                            </dd>
                        </div>
                        <div className="flex justify-between gap-4">
                            <dt className="text-slate-500">Jatuh tempo</dt>
                            <dd className="font-medium text-[#0F172A]">
                                {formatDateOnly(purchase.due_date)}
                            </dd>
                        </div>
                        <div className="flex justify-between gap-4">
                            <dt className="text-slate-500">Dibuat oleh</dt>
                            <dd className="font-medium text-[#0F172A]">
                                {purchase.creator?.name || '-'}
                            </dd>
                        </div>
                        <div className="flex justify-between gap-4">
                            <dt className="text-slate-500">Catatan</dt>
                            <dd className="font-medium text-[#0F172A]">
                                {purchase.notes || '-'}
                            </dd>
                        </div>
                    </dl>
                </div>

                <div className="rounded-lg border border-slate-200 bg-white p-5">
                    <dl className="space-y-2 text-sm">
                        <div className="flex justify-between gap-4">
                            <dt className="text-slate-500">Subtotal</dt>
                            <dd className="font-medium text-[#0F172A]">
                                {formatRupiah(purchase.subtotal)}
                            </dd>
                        </div>
                        <div className="flex justify-between gap-4">
                            <dt className="text-slate-500">Diskon</dt>
                            <dd className="font-medium text-[#0F172A]">
                                -{formatRupiah(purchase.discount_amount)}
                            </dd>
                        </div>
                        <div className="flex justify-between gap-4">
                            <dt className="text-slate-500">
                                Pajak ({Number(purchase.tax_percent)}%)
                            </dt>
                            <dd className="font-medium text-[#0F172A]">
                                {formatRupiah(purchase.tax_amount)}
                            </dd>
                        </div>
                        <div className="flex justify-between gap-4 border-t border-slate-200 pt-2">
                            <dt className="font-semibold text-slate-700">
                                Total PO
                            </dt>
                            <dd className="font-semibold text-[#0F172A]">
                                {formatRupiah(purchase.total)}
                            </dd>
                        </div>
                        <div className="flex justify-between gap-4">
                            <dt className="text-slate-500">Terbayar</dt>
                            <dd className="font-medium text-[#15803D]">
                                {formatRupiah(purchase.paid_amount)}
                            </dd>
                        </div>
                        <div className="flex justify-between gap-4">
                            <dt className="text-slate-500">Sisa hutang</dt>
                            <dd
                                className={
                                    'font-semibold ' +
                                    (isPaid
                                        ? 'text-[#15803D]'
                                        : 'text-[#DC2626]')
                                }
                            >
                                {isPaid
                                    ? 'Lunas'
                                    : formatRupiah(remaining)}
                            </dd>
                        </div>
                    </dl>
                </div>
            </div>

            <h3 className="mb-3 mt-8 text-base font-semibold text-[#0F172A]">
                Barang yang dipesan
            </h3>

            <div className="overflow-hidden rounded-lg border border-slate-200 bg-white">
                <div className="overflow-x-auto">
                    <table className="w-full text-left text-sm">
                        <thead>
                            <tr className="border-b border-slate-200 text-slate-500">
                                <th className="px-5 py-3 font-medium">Produk</th>
                                <th className="px-5 py-3 font-medium">SKU</th>
                                <th className="px-5 py-3 font-medium">
                                    Dipesan
                                </th>
                                <th className="px-5 py-3 font-medium">
                                    Diterima
                                </th>
                                <th className="px-5 py-3 font-medium">
                                    Harga beli
                                </th>
                                <th className="px-5 py-3 font-medium">
                                    Subtotal
                                </th>
                            </tr>
                        </thead>
                        <tbody>
                            {purchase.items.map((item) => (
                                <tr
                                    key={item.id}
                                    className="border-b border-slate-100 last:border-0"
                                >
                                    <td className="px-5 py-3 font-medium text-[#0F172A]">
                                        {item.product?.name || '-'}
                                    </td>
                                    <td className="px-5 py-3 text-slate-600">
                                        {item.product?.sku || '-'}
                                    </td>
                                    <td className="px-5 py-3 text-slate-600">
                                        {item.qty_ordered}
                                    </td>
                                    <td className="px-5 py-3 font-medium text-[#0F172A]">
                                        {item.qty_received} /{' '}
                                        {item.qty_ordered}
                                    </td>
                                    <td className="whitespace-nowrap px-5 py-3 text-slate-600">
                                        {formatRupiah(item.purchase_price)}
                                    </td>
                                    <td className="whitespace-nowrap px-5 py-3 font-medium text-[#0F172A]">
                                        {formatRupiah(item.subtotal)}
                                    </td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                </div>
            </div>

            {purchase.receipts.length > 0 && (
                <>
                    <h3 className="mb-3 mt-8 text-base font-semibold text-[#0F172A]">
                        Penerimaan barang
                    </h3>
                    <div className="space-y-3">
                        {purchase.receipts.map((receipt) => (
                            <div
                                key={receipt.id}
                                className="rounded-lg border border-slate-200 bg-white p-5"
                            >
                                <div className="flex flex-wrap justify-between gap-2 text-sm">
                                    <span className="font-medium text-[#0F172A]">
                                        {receipt.number}
                                    </span>
                                    <span className="text-slate-500">
                                        {formatDate(receipt.received_at)} &middot;{' '}
                                        {receipt.receiver?.name || '-'}
                                    </span>
                                </div>
                                <ul className="mt-2 space-y-1 text-sm text-slate-600">
                                    {receipt.items.map((receiptItem) => (
                                        <li key={receiptItem.id}>
                                            {receiptItem.product?.name || '-'}
                                            {' — '}
                                            {receiptItem.qty} pcs
                                        </li>
                                    ))}
                                </ul>
                                {receipt.notes && (
                                    <p className="mt-2 text-sm text-slate-500">
                                        {receipt.notes}
                                    </p>
                                )}
                            </div>
                        ))}
                    </div>
                </>
            )}

            <h3 className="mb-3 mt-8 text-base font-semibold text-[#0F172A]">
                Pembayaran hutang
            </h3>

            {purchase.payments.length === 0 && (
                <p className="mb-4 text-sm text-slate-500">
                    Belum ada pembayaran untuk PO ini.
                </p>
            )}

            {purchase.payments.length > 0 && (
                <div className="mb-5 overflow-hidden rounded-lg border border-slate-200 bg-white">
                    <div className="overflow-x-auto">
                        <table className="w-full text-left text-sm">
                            <thead>
                                <tr className="border-b border-slate-200 text-slate-500">
                                    <th className="px-5 py-3 font-medium">
                                        Tanggal
                                    </th>
                                    <th className="px-5 py-3 font-medium">
                                        Jumlah
                                    </th>
                                    <th className="px-5 py-3 font-medium">
                                        Metode
                                    </th>
                                    <th className="px-5 py-3 font-medium">
                                        Referensi
                                    </th>
                                    <th className="px-5 py-3 font-medium">
                                        Oleh
                                    </th>
                                </tr>
                            </thead>
                            <tbody>
                                {purchase.payments.map((payment) => (
                                    <tr
                                        key={payment.id}
                                        className="border-b border-slate-100 last:border-0"
                                    >
                                        <td className="whitespace-nowrap px-5 py-3 text-slate-600">
                                            {formatDateOnly(
                                                payment.payment_date,
                                            )}
                                        </td>
                                        <td className="whitespace-nowrap px-5 py-3 font-medium text-[#0F172A]">
                                            {formatRupiah(payment.amount)}
                                        </td>
                                        <td className="px-5 py-3 text-slate-600">
                                            {paymentMethods[payment.method] ||
                                                payment.method}
                                        </td>
                                        <td className="px-5 py-3 text-slate-600">
                                            {payment.reference || '-'}
                                        </td>
                                        <td className="px-5 py-3 text-slate-600">
                                            {payment.payer?.name || '-'}
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                </div>
            )}

            {!isPaid && purchase.status !== 'dibatalkan' && (
                <form
                    onSubmit={submitPayment}
                    className="rounded-lg border border-slate-200 bg-white p-6"
                >
                    <h4 className="text-base font-semibold text-[#0F172A]">
                        Bayar hutang (sisa {formatRupiah(remaining)})
                    </h4>

                    <div className="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div>
                            <label
                                htmlFor="payment_date"
                                className="block text-sm font-medium text-slate-700"
                            >
                                Tanggal bayar
                            </label>
                            <input
                                id="payment_date"
                                type="date"
                                value={payForm.data.payment_date}
                                onChange={(e) =>
                                    payForm.setData(
                                        'payment_date',
                                        e.target.value,
                                    )
                                }
                                className={inputClass}
                            />
                            <InputError
                                message={payForm.errors.payment_date}
                                className="mt-2"
                            />
                        </div>

                        <div>
                            <label
                                htmlFor="amount"
                                className="block text-sm font-medium text-slate-700"
                            >
                                Jumlah (Rp)
                            </label>
                            <input
                                id="amount"
                                type="number"
                                min="1"
                                max={remaining}
                                value={payForm.data.amount}
                                onChange={(e) =>
                                    payForm.setData(
                                        'amount',
                                        e.target.value,
                                    )
                                }
                                placeholder={String(Math.round(remaining))}
                                className={inputClass}
                            />
                            <InputError
                                message={payForm.errors.amount}
                                className="mt-2"
                            />
                        </div>

                        <div>
                            <label
                                htmlFor="method"
                                className="block text-sm font-medium text-slate-700"
                            >
                                Metode bayar
                            </label>
                            <select
                                id="method"
                                value={payForm.data.method}
                                onChange={(e) =>
                                    payForm.setData('method', e.target.value)
                                }
                                className={inputClass}
                            >
                                {Object.entries(paymentMethods).map(
                                    ([value, label]) => (
                                        <option key={value} value={value}>
                                            {label}
                                        </option>
                                    ),
                                )}
                            </select>
                            <InputError
                                message={payForm.errors.method}
                                className="mt-2"
                            />
                        </div>

                        <div>
                            <label
                                htmlFor="reference"
                                className="block text-sm font-medium text-slate-700"
                            >
                                Referensi (opsional)
                            </label>
                            <input
                                id="reference"
                                type="text"
                                value={payForm.data.reference}
                                onChange={(e) =>
                                    payForm.setData(
                                        'reference',
                                        e.target.value,
                                    )
                                }
                                placeholder="Mis. nomor bukti transfer"
                                className={inputClass}
                            />
                            <InputError
                                message={payForm.errors.reference}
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
                            value={payForm.data.notes}
                            onChange={(e) =>
                                payForm.setData('notes', e.target.value)
                            }
                            className={inputClass}
                        />
                        <InputError
                            message={payForm.errors.notes}
                            className="mt-2"
                        />
                    </div>

                    <div className="mt-6 flex justify-end">
                        <button
                            type="submit"
                            disabled={payForm.processing}
                            className={btnPrimary}
                        >
                            Simpan Pembayaran
                        </button>
                    </div>
                </form>
            )}
        </AuthenticatedLayout>
    );
}
