import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { formatRupiah } from '@/utils/format';
import { Head, Link, router, useForm } from '@inertiajs/react';
import { useState } from 'react';

const inputClass =
    'mt-1 block w-full min-h-[44px] rounded-md border-slate-300 shadow-sm focus:border-[#DC2626] focus:ring-[#DC2626] text-[#0F172A]';

const btnPrimary =
    'inline-flex min-h-[44px] items-center justify-center rounded-md bg-[#DC2626] px-5 py-2 text-sm font-semibold text-white hover:bg-red-700 focus:outline-none focus:ring-2 focus:ring-[#DC2626] focus:ring-offset-2 disabled:opacity-50';

const btnSecondary =
    'inline-flex min-h-[44px] items-center justify-center rounded-md border border-slate-300 bg-white px-5 py-2 text-sm font-semibold text-[#0F172A] hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-slate-400 focus:ring-offset-2';

const STATUS_LABEL = {
    held: 'Ditahan',
    completed: 'Selesai',
    voided: 'Batal',
};

const STATUS_CLASS = {
    held: 'bg-amber-100 text-amber-800',
    completed: 'bg-green-100 text-green-800',
    voided: 'bg-red-100 text-red-800',
};

const METHOD_LABEL = {
    tunai: 'Tunai',
    transfer: 'Transfer',
    qris: 'QRIS',
    debit: 'Debit',
    kartu: 'Kartu Kredit',
};

export default function PenjualanShow({ sale }) {
    const [showVoid, setShowVoid] = useState(false);
    const { data, setData, post, processing, errors } = useForm({ void_reason: '' });

    const submitVoid = (e) => {
        e.preventDefault();
        post(route('penjualan.void', sale.id), {
            onSuccess: () => setShowVoid(false),
        });
    };

    const resumeHeld = () => {
        router.get(route('kasir.index'), { held: sale.id });
    };

    return (
        <AuthenticatedLayout
            header={
                <div className="flex flex-wrap items-center justify-between gap-3">
                    <h2 className="text-xl font-semibold leading-tight text-[#0F172A]">
                        {sale.invoice_number}
                    </h2>
                    <span
                        className={
                            'inline-flex rounded-full px-3 py-1 text-xs font-semibold ' +
                            STATUS_CLASS[sale.status]
                        }
                    >
                        {STATUS_LABEL[sale.status]}
                    </span>
                </div>
            }
        >
            <Head title={'Penjualan ' + sale.invoice_number} />

            <div className="grid gap-6 lg:grid-cols-3">
                <div className="rounded-md border border-slate-200 bg-white p-5 shadow-sm">
                    <h3 className="text-base font-semibold text-[#0F172A]">Transaksi</h3>
                    <dl className="mt-3 space-y-2 text-sm">
                        <div className="flex justify-between">
                            <dt className="text-slate-600">Outlet</dt>
                            <dd className="font-medium">{sale.outlet?.name}</dd>
                        </div>
                        <div className="flex justify-between">
                            <dt className="text-slate-600">Kasir</dt>
                            <dd className="font-medium">{sale.user?.name}</dd>
                        </div>
                        <div className="flex justify-between">
                            <dt className="text-slate-600">Pelanggan</dt>
                            <dd className="font-medium">{sale.customer?.name || '-'}</dd>
                        </div>
                        <div className="flex justify-between">
                            <dt className="text-slate-600">Tanggal</dt>
                            <dd className="font-medium">
                                {new Date(sale.created_at).toLocaleString('id-ID')}
                            </dd>
                        </div>
                        {sale.completed_at && (
                            <div className="flex justify-between">
                                <dt className="text-slate-600">Selesai</dt>
                                <dd className="font-medium">
                                    {new Date(sale.completed_at).toLocaleString('id-ID')}
                                </dd>
                            </div>
                        )}
                        {sale.voided_at && (
                            <div className="flex justify-between">
                                <dt className="text-slate-600">Dibatalkan</dt>
                                <dd className="font-medium">
                                    {new Date(sale.voided_at).toLocaleString('id-ID')}
                                </dd>
                            </div>
                        )}
                        {sale.void_reason && (
                            <div>
                                <dt className="text-slate-600">Alasan batal</dt>
                                <dd className="mt-1 font-medium">{sale.void_reason}</dd>
                            </div>
                        )}
                        {sale.notes && (
                            <div>
                                <dt className="text-slate-600">Catatan</dt>
                                <dd className="mt-1 font-medium">{sale.notes}</dd>
                            </div>
                        )}
                    </dl>

                    <div className="mt-5 flex flex-wrap gap-2">
                        {sale.status === 'completed' && (
                            <Link href={route('penjualan.struk', sale.id)} className={btnPrimary}>
                                Lihat Struk
                            </Link>
                        )}
                        {sale.status === 'held' && (
                            <button type="button" onClick={resumeHeld} className={btnPrimary}>
                                Lanjutkan di Kasir
                            </button>
                        )}
                        {sale.status === 'completed' && (
                            <button
                                type="button"
                                onClick={() => setShowVoid(true)}
                                className={btnSecondary}
                            >
                                Batalkan Transaksi
                            </button>
                        )}
                    </div>

                    {showVoid && (
                        <form onSubmit={submitVoid} className="mt-5 border-t border-slate-200 pt-4">
                            <label
                                className="text-sm font-medium text-slate-700"
                                htmlFor="void_reason"
                            >
                                Alasan pembatalan (stok akan dikembalikan)
                            </label>
                            <textarea
                                id="void_reason"
                                value={data.void_reason}
                                onChange={(e) => setData('void_reason', e.target.value)}
                                rows="3"
                                className={inputClass}
                                placeholder="Contoh: pelanggan salah bayar, barang rusak"
                            />
                            {errors.void_reason && (
                                <p className="mt-1 text-sm text-[#DC2626]">{errors.void_reason}</p>
                            )}
                            <div className="mt-3 flex gap-2">
                                <button type="submit" disabled={processing} className={btnPrimary}>
                                    Ya, Batalkan
                                </button>
                                <button
                                    type="button"
                                    onClick={() => setShowVoid(false)}
                                    className={btnSecondary}
                                >
                                    Urungkan
                                </button>
                            </div>
                        </form>
                    )}
                </div>

                <div className="rounded-md border border-slate-200 bg-white p-5 shadow-sm lg:col-span-2">
                    <h3 className="text-base font-semibold text-[#0F172A]">Barang</h3>
                    <div className="mt-3 overflow-x-auto">
                        <table className="w-full min-w-[480px] text-left text-sm">
                            <thead className="border-b border-slate-200">
                                <tr>
                                    <th className="py-2 font-semibold text-[#0F172A]">Barang</th>
                                    <th className="py-2 text-right font-semibold text-[#0F172A]">Harga</th>
                                    <th className="py-2 text-right font-semibold text-[#0F172A]">Diskon</th>
                                    <th className="py-2 text-right font-semibold text-[#0F172A]">Qty</th>
                                    <th className="py-2 text-right font-semibold text-[#0F172A]">Subtotal</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-slate-100">
                                {sale.items.map((item) => (
                                    <tr key={item.id}>
                                        <td className="py-2 font-medium text-[#0F172A]">
                                            {item.product_name}
                                        </td>
                                        <td className="py-2 text-right">{formatRupiah(item.price)}</td>
                                        <td className="py-2 text-right">
                                            {formatRupiah(item.discount)}
                                        </td>
                                        <td className="py-2 text-right">{item.qty}</td>
                                        <td className="py-2 text-right font-semibold">
                                            {formatRupiah(item.subtotal)}
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>

                    <dl className="mt-4 space-y-2 border-t border-slate-200 pt-4 text-sm">
                        <div className="flex justify-between">
                            <dt className="text-slate-600">Subtotal</dt>
                            <dd className="font-medium">{formatRupiah(sale.subtotal)}</dd>
                        </div>
                        {Number(sale.discount_total) > 0 && Number(sale.global_discount_percent) > 0 && (
                            <div className="flex justify-between">
                                <dt className="text-slate-600">
                                    Diskon ({Number(sale.global_discount_percent)}%)
                                </dt>
                                <dd className="font-medium text-[#DC2626]">
                                    -
                                    {formatRupiah(
                                        Number(sale.subtotal) *
                                            Number(sale.global_discount_percent) /
                                            100,
                                    )}
                                </dd>
                            </div>
                        )}
                        {Number(sale.promo_discount) > 0 && (
                            <div className="flex justify-between">
                                <dt className="text-slate-600">
                                    Promo {sale.promo_code}
                                </dt>
                                <dd className="font-medium text-[#DC2626]">
                                    -{formatRupiah(sale.promo_discount)}
                                </dd>
                            </div>
                        )}
                        {Number(sale.points_redeemed) > 0 && (
                            <div className="flex justify-between">
                                <dt className="text-slate-600">
                                    Tukar poin ({sale.points_redeemed} poin)
                                </dt>
                                <dd className="font-medium text-[#DC2626]">
                                    -{formatRupiah(Number(sale.points_redeemed) * 100)}
                                </dd>
                            </div>
                        )}
                        {Number(sale.points_earned) > 0 && (
                            <div className="flex justify-between">
                                <dt className="text-slate-600">Poin diperoleh</dt>
                                <dd className="font-medium text-[#15803D]">
                                    +{sale.points_earned} poin
                                </dd>
                            </div>
                        )}
                        {sale.tax_enabled && (
                            <div className="flex justify-between">
                                <dt className="text-slate-600">
                                    PPN 11% ({sale.tax_mode === 'inclusive' ? 'termasuk' : 'di luar'} harga)
                                </dt>
                                <dd className="font-medium">{formatRupiah(sale.tax_total)}</dd>
                            </div>
                        )}
                        <div className="flex justify-between border-t border-slate-200 pt-2 text-base">
                            <dt className="font-semibold text-[#0F172A]">Total</dt>
                            <dd className="font-bold text-[#DC2626]">
                                {formatRupiah(sale.grand_total)}
                            </dd>
                        </div>
                    </dl>

                    {sale.payments.length > 0 && (
                        <>
                            <h3 className="mt-6 text-base font-semibold text-[#0F172A]">Pembayaran</h3>
                            <ul className="mt-2 divide-y divide-slate-100 text-sm">
                                {sale.payments.map((payment) => (
                                    <li key={payment.id} className="flex justify-between py-2">
                                        <span className="text-slate-600">
                                            {METHOD_LABEL[payment.method]}
                                            {payment.reference ? ' - ' + payment.reference : ''}
                                        </span>
                                        <span className="font-medium">
                                            {formatRupiah(payment.amount)}
                                        </span>
                                    </li>
                                ))}
                                <li className="flex justify-between py-2">
                                    <span className="text-slate-600">Total dibayar</span>
                                    <span className="font-medium">{formatRupiah(sale.paid_total)}</span>
                                </li>
                                <li className="flex justify-between py-2">
                                    <span className="text-slate-600">Kembalian</span>
                                    <span className="font-semibold text-[#15803D]">
                                        {formatRupiah(sale.change_total)}
                                    </span>
                                </li>
                            </ul>
                        </>
                    )}
                </div>
            </div>
        </AuthenticatedLayout>
    );
}
