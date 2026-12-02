import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, Link, useForm } from '@inertiajs/react';

const inputClass =
    'block w-full min-h-[44px] rounded-md border-slate-300 shadow-sm focus:border-[#DC2626] focus:ring-[#DC2626] text-[#0F172A]';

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

export default function OpnameShow({ opname }) {
    const { data, setData, post, processing, errors } = useForm({
        counts: opname.items.map((item) => ({
            product_id: item.product_id,
            counted_stock: item.counted_stock ?? item.recorded_stock,
        })),
    });

    const setCount = (productId, value) => {
        setData(
            'counts',
            data.counts.map((count) =>
                count.product_id === productId
                    ? { ...count, counted_stock: parseInt(value || '0', 10) }
                    : count,
            ),
        );
    };

    const countedFor = (productId) => {
        const found = data.counts.find(
            (count) => count.product_id === productId,
        );

        return found ? found.counted_stock : 0;
    };

    const submitComplete = (e) => {
        e.preventDefault();
        post(route('opname.complete', opname.id));
    };

    const cancel = () => {
        post(route('opname.cancel', opname.id));
    };

    const isDraft = opname.status === 'draft';

    return (
        <AuthenticatedLayout
            header={
                <h2 className="text-xl font-semibold leading-tight text-[#0F172A]">
                    Opname {opname.number}
                </h2>
            }
        >
            <Head title={`Opname ${opname.number}`} />

            <div className="mb-5 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <Link href={route('opname.index')} className={btnSecondary}>
                    Kembali ke Daftar
                </Link>

                {isDraft && (
                    <button
                        type="button"
                        onClick={cancel}
                        className={btnSecondary}
                    >
                        Batalkan Opname
                    </button>
                )}
            </div>

            <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div className="rounded-lg border border-slate-200 bg-white p-5">
                    <dl className="space-y-2 text-sm">
                        <div className="flex justify-between gap-4">
                            <dt className="text-slate-500">Status</dt>
                            <dd className="font-medium text-[#0F172A]">
                                {opname.status === 'draft' && 'Draf'}
                                {opname.status === 'selesai' && 'Selesai'}
                                {opname.status === 'dibatalkan' &&
                                    'Dibatalkan'}
                            </dd>
                        </div>
                        <div className="flex justify-between gap-4">
                            <dt className="text-slate-500">Gudang</dt>
                            <dd className="font-medium text-[#0F172A]">
                                {opname.warehouse?.name || '-'}
                            </dd>
                        </div>
                        <div className="flex justify-between gap-4">
                            <dt className="text-slate-500">Dibuat oleh</dt>
                            <dd className="font-medium text-[#0F172A]">
                                {opname.creator?.name || '-'}
                            </dd>
                        </div>
                        <div className="flex justify-between gap-4">
                            <dt className="text-slate-500">Catatan</dt>
                            <dd className="font-medium text-[#0F172A]">
                                {opname.notes || '-'}
                            </dd>
                        </div>
                    </dl>
                </div>

                <div className="rounded-lg border border-slate-200 bg-white p-5">
                    <dl className="space-y-2 text-sm">
                        <div className="flex justify-between gap-4">
                            <dt className="text-slate-500">Dibuat</dt>
                            <dd className="font-medium text-[#0F172A]">
                                {formatDate(opname.created_at)}
                            </dd>
                        </div>
                        <div className="flex justify-between gap-4">
                            <dt className="text-slate-500">Selesai</dt>
                            <dd className="font-medium text-[#0F172A]">
                                {formatDate(opname.completed_at)}
                            </dd>
                        </div>
                    </dl>
                </div>
            </div>

            <form onSubmit={submitComplete}>
                <h3 className="mb-3 mt-8 text-base font-semibold text-[#0F172A]">
                    Hasil hitung fisik
                </h3>

                <div className="overflow-hidden rounded-lg border border-slate-200 bg-white">
                    <div className="overflow-x-auto">
                        <table className="w-full text-left text-sm">
                            <thead>
                                <tr className="border-b border-slate-200 text-slate-500">
                                    <th className="px-5 py-3 font-medium">
                                        Produk
                                    </th>
                                    <th className="px-5 py-3 font-medium">SKU</th>
                                    <th className="px-5 py-3 font-medium">
                                        Tercatat
                                    </th>
                                    <th className="px-5 py-3 font-medium">
                                        Hasil hitung
                                    </th>
                                    <th className="px-5 py-3 font-medium">
                                        Selisih
                                    </th>
                                </tr>
                            </thead>
                            <tbody>
                                {opname.items.map((item) => {
                                    const counted = isDraft
                                        ? countedFor(item.product_id)
                                        : (item.counted_stock ?? 0);
                                    const difference =
                                        counted - item.recorded_stock;

                                    return (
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
                                                {item.recorded_stock}
                                            </td>
                                            <td className="px-5 py-3">
                                                {isDraft ? (
                                                    <input
                                                        type="number"
                                                        min="0"
                                                        value={counted}
                                                        onChange={(e) =>
                                                            setCount(
                                                                item.product_id,
                                                                e.target.value,
                                                            )
                                                        }
                                                        className={inputClass}
                                                    />
                                                ) : (
                                                    <span className="font-medium text-[#0F172A]">
                                                        {item.counted_stock ?? '-'}
                                                    </span>
                                                )}
                                            </td>
                                            <td
                                                className={
                                                    'px-5 py-3 font-medium ' +
                                                    (difference === 0
                                                        ? 'text-slate-600'
                                                        : difference > 0
                                                          ? 'text-[#15803D]'
                                                          : 'text-[#DC2626]')
                                                }
                                            >
                                                {difference > 0 ? '+' : ''}
                                                {difference}
                                            </td>
                                        </tr>
                                    );
                                })}
                            </tbody>
                        </table>
                    </div>
                </div>

                {errors.counts && (
                    <p className="mt-2 text-sm text-[#DC2626]">
                        {errors.counts}
                    </p>
                )}

                {isDraft && (
                    <div className="mt-5 flex justify-end">
                        <button
                            type="submit"
                            disabled={processing}
                            className={btnPrimary}
                        >
                            Selesaikan Opname
                        </button>
                    </div>
                )}
            </form>
        </AuthenticatedLayout>
    );
}
