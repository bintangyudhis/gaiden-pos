import { formatRupiah } from '@/utils/format';
import { Head, Link } from '@inertiajs/react';

const METHOD_LABEL = {
    tunai: 'Tunai',
    transfer: 'Transfer',
    qris: 'QRIS',
    debit: 'Debit',
    kartu: 'Kartu Kredit',
};

export default function Receipt({ sale }) {
    const printReceipt = () => window.print();

    return (
        <div className="min-h-screen bg-slate-100 px-4 py-6">
            <Head title={'Struk ' + sale.invoice_number} />
            <style>{`
                @media print {
                    body { background: #fff !important; }
                    .no-print { display: none !important; }
                    .receipt { box-shadow: none !important; margin: 0 !important; }
                }
                @page { size: 80mm auto; margin: 0; }
            `}</style>

            <div className="no-print mx-auto mb-4 flex max-w-[80mm] flex-wrap gap-2">
                <button
                    type="button"
                    onClick={printReceipt}
                    className="inline-flex min-h-[44px] flex-1 items-center justify-center rounded-md bg-[#DC2626] px-5 py-2 text-sm font-semibold text-white hover:bg-red-700"
                >
                    Cetak Struk
                </button>
                <Link
                    href={route('penjualan.show', sale.id)}
                    className="inline-flex min-h-[44px] items-center justify-center rounded-md border border-slate-300 bg-white px-5 py-2 text-sm font-semibold text-[#0F172A] hover:bg-slate-50"
                >
                    Kembali
                </Link>
            </div>

            <div className="receipt mx-auto w-[80mm] max-w-full bg-white p-4 font-mono text-[13px] leading-relaxed text-black shadow">
                <div className="text-center">
                    <p className="text-base font-bold">{sale.outlet?.name || 'Gaiden POS'}</p>
                    {sale.outlet?.address && <p>{sale.outlet.address}</p>}
                    {sale.outlet?.phone && <p>Telp: {sale.outlet.phone}</p>}
                </div>

                <p className="my-2 border-t border-dashed border-black" />

                <p>No: {sale.invoice_number}</p>
                <p>Tanggal: {new Date(sale.created_at).toLocaleString('id-ID')}</p>
                <p>Kasir: {sale.user?.name}</p>
                {sale.customer && <p>Pelanggan: {sale.customer.name}</p>}

                <p className="my-2 border-t border-dashed border-black" />

                {sale.items.map((item) => (
                    <div key={item.id} className="mb-1">
                        <p>{item.product_name}</p>
                        <p className="flex justify-between">
                            <span>
                                {item.qty} x {formatRupiah(item.price)}
                                {Number(item.discount) > 0 &&
                                    ' - ' + formatRupiah(item.discount)}
                            </span>
                            <span>{formatRupiah(item.subtotal)}</span>
                        </p>
                    </div>
                ))}

                <p className="my-2 border-t border-dashed border-black" />

                <p className="flex justify-between">
                    <span>Subtotal</span>
                    <span>{formatRupiah(sale.subtotal)}</span>
                </p>
                {Number(sale.discount_total) > 0 && Number(sale.global_discount_percent) > 0 && (
                    <p className="flex justify-between">
                        <span>Diskon ({Number(sale.global_discount_percent)}%)</span>
                        <span>
                            -
                            {formatRupiah(
                                Number(sale.subtotal) *
                                    Number(sale.global_discount_percent) /
                                    100,
                            )}
                        </span>
                    </p>
                )}
                {Number(sale.promo_discount) > 0 && (
                    <p className="flex justify-between">
                        <span>Promo {sale.promo_code}</span>
                        <span>-{formatRupiah(sale.promo_discount)}</span>
                    </p>
                )}
                {Number(sale.points_redeemed) > 0 && (
                    <p className="flex justify-between">
                        <span>Tukar poin ({sale.points_redeemed} poin)</span>
                        <span>-{formatRupiah(Number(sale.points_redeemed) * 100)}</span>
                    </p>
                )}
                {sale.tax_enabled && (
                    <p className="flex justify-between">
                        <span>PPN 11%</span>
                        <span>{formatRupiah(sale.tax_total)}</span>
                    </p>
                )}
                <p className="flex justify-between font-bold">
                    <span>TOTAL</span>
                    <span>{formatRupiah(sale.grand_total)}</span>
                </p>

                <p className="my-2 border-t border-dashed border-black" />

                {sale.payments.map((payment) => (
                    <p key={payment.id} className="flex justify-between">
                        <span>
                            {METHOD_LABEL[payment.method]}
                            {payment.reference ? ' (' + payment.reference + ')' : ''}
                        </span>
                        <span>{formatRupiah(payment.amount)}</span>
                    </p>
                ))}
                <p className="flex justify-between">
                    <span>Kembalian</span>
                    <span>{formatRupiah(sale.change_total)}</span>
                </p>

                <p className="my-2 border-t border-dashed border-black" />

                <p className="text-center">Terima kasih sudah berbelanja</p>
                <p className="text-center">Barang yang sudah dibeli tidak dapat ditukar</p>
            </div>
        </div>
    );
}
