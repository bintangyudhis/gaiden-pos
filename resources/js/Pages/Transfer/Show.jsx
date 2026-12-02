import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, Link, router } from '@inertiajs/react';

const btnPrimary =
    'inline-flex min-h-[44px] items-center justify-center rounded-md bg-[#DC2626] px-5 py-2 text-sm font-semibold text-white hover:bg-red-700 focus:outline-none focus:ring-2 focus:ring-[#DC2626] focus:ring-offset-2 disabled:opacity-50';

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

export default function TransferShow({ transfer }) {
    const postAction = (action) => {
        router.post(route(`transfer.${action}`, transfer.id));
    };

    return (
        <AuthenticatedLayout
            header={
                <h2 className="text-xl font-semibold leading-tight text-[#0F172A]">
                    Transfer {transfer.number}
                </h2>
            }
        >
            <Head title={`Transfer ${transfer.number}`} />

            <div className="mb-5 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <Link href={route('transfer.index')} className={btnSecondary}>
                    Kembali ke Daftar
                </Link>

                <div className="flex gap-2">
                    {transfer.status === 'draft' && (
                        <>
                            <button
                                type="button"
                                onClick={() => postAction('send')}
                                className={btnPrimary}
                            >
                                Kirim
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
                    {transfer.status === 'dikirim' && (
                        <>
                            <button
                                type="button"
                                onClick={() => postAction('receive')}
                                className={btnPrimary}
                            >
                                Terima di Tujuan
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
                </div>
            </div>

            <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div className="rounded-lg border border-slate-200 bg-white p-5">
                    <dl className="space-y-2 text-sm">
                        <div className="flex justify-between gap-4">
                            <dt className="text-slate-500">Status</dt>
                            <dd className="font-medium text-[#0F172A]">
                                {transfer.status === 'draf' && 'Draf'}
                                {transfer.status === 'dikirim' && 'Dikirim'}
                                {transfer.status === 'diterima' && 'Diterima'}
                                {transfer.status === 'dibatalkan' &&
                                    'Dibatalkan'}
                            </dd>
                        </div>
                        <div className="flex justify-between gap-4">
                            <dt className="text-slate-500">Dari gudang</dt>
                            <dd className="font-medium text-[#0F172A]">
                                {transfer.from_warehouse?.name || '-'}
                            </dd>
                        </div>
                        <div className="flex justify-between gap-4">
                            <dt className="text-slate-500">Ke gudang</dt>
                            <dd className="font-medium text-[#0F172A]">
                                {transfer.to_warehouse?.name || '-'}
                            </dd>
                        </div>
                        <div className="flex justify-between gap-4">
                            <dt className="text-slate-500">Dibuat oleh</dt>
                            <dd className="font-medium text-[#0F172A]">
                                {transfer.creator?.name || '-'}
                            </dd>
                        </div>
                    </dl>
                </div>

                <div className="rounded-lg border border-slate-200 bg-white p-5">
                    <dl className="space-y-2 text-sm">
                        <div className="flex justify-between gap-4">
                            <dt className="text-slate-500">Dibuat</dt>
                            <dd className="font-medium text-[#0F172A]">
                                {formatDate(transfer.created_at)}
                            </dd>
                        </div>
                        <div className="flex justify-between gap-4">
                            <dt className="text-slate-500">Dikirim</dt>
                            <dd className="font-medium text-[#0F172A]">
                                {formatDate(transfer.sent_at)}
                            </dd>
                        </div>
                        <div className="flex justify-between gap-4">
                            <dt className="text-slate-500">Diterima</dt>
                            <dd className="font-medium text-[#0F172A]">
                                {formatDate(transfer.received_at)}
                            </dd>
                        </div>
                        <div className="flex justify-between gap-4">
                            <dt className="text-slate-500">Catatan</dt>
                            <dd className="font-medium text-[#0F172A]">
                                {transfer.notes || '-'}
                            </dd>
                        </div>
                    </dl>
                </div>
            </div>

            <h3 className="mb-3 mt-8 text-base font-semibold text-[#0F172A]">
                Barang yang dipindah
            </h3>

            <div className="overflow-hidden rounded-lg border border-slate-200 bg-white">
                <div className="overflow-x-auto">
                    <table className="w-full text-left text-sm">
                        <thead>
                            <tr className="border-b border-slate-200 text-slate-500">
                                <th className="px-5 py-3 font-medium">Produk</th>
                                <th className="px-5 py-3 font-medium">SKU</th>
                                <th className="px-5 py-3 font-medium">Jumlah</th>
                            </tr>
                        </thead>
                        <tbody>
                            {transfer.items.map((item) => (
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
                                    <td className="px-5 py-3 font-medium text-[#0F172A]">
                                        {item.qty}
                                    </td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                </div>
            </div>
        </AuthenticatedLayout>
    );
}
