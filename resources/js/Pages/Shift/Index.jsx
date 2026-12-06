import InputError from '@/Components/InputError';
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

function formatTanggal(value) {
    if (!value) {
        return '-';
    }

    return new Date(value).toLocaleString('id-ID');
}

export default function ShiftIndex({ shifts, currentShift, outlets, filters }) {
    const [outletFilter, setOutletFilter] = useState(filters.outlet_id || '');
    const [statusFilter, setStatusFilter] = useState(filters.status || '');
    const [showClose, setShowClose] = useState(false);

    const openForm = useForm({ outlet_id: '', opening_cash: '', notes: '' });
    const closeForm = useForm({ closing_cash: '', notes: '' });

    const applyFilters = (e) => {
        e.preventDefault();
        router.get(
            route('shift.index'),
            {
                ...(outletFilter ? { outlet_id: outletFilter } : {}),
                ...(statusFilter ? { status: statusFilter } : {}),
            },
            { preserveState: true, replace: true },
        );
    };

    const submitOpen = (e) => {
        e.preventDefault();
        openForm.post(route('shift.store'), {
            onSuccess: () => openForm.reset(),
        });
    };

    const submitClose = (e) => {
        e.preventDefault();
        closeForm.post(route('shift.close', currentShift.id), {
            onSuccess: () => {
                setShowClose(false);
                closeForm.reset();
            },
        });
    };

    return (
        <AuthenticatedLayout
            header={
                <h2 className="text-xl font-semibold leading-tight text-[#0F172A]">
                    Shift Kasir
                </h2>
            }
        >
            <Head title="Shift Kasir" />

            {currentShift ? (
                <div className="mb-6 rounded-md border border-slate-200 bg-white p-5 shadow-sm">
                    <div className="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                        <div>
                            <p className="text-sm text-slate-600">Shift sedang berjalan</p>
                            <p className="mt-1 text-lg font-bold text-[#0F172A]">
                                {currentShift.outlet.name}
                            </p>
                            <p className="text-sm text-slate-600">
                                Dibuka {formatTanggal(currentShift.opened_at)} &middot;
                                Modal awal {formatRupiah(currentShift.opening_cash)}
                            </p>
                        </div>
                        <button
                            type="button"
                            className={btnPrimary}
                            onClick={() => setShowClose(true)}
                        >
                            Tutup Shift
                        </button>
                    </div>

                    {showClose && (
                        <form onSubmit={submitClose} className="mt-5 border-t border-slate-200 pt-5">
                            <div className="grid gap-4 sm:grid-cols-2">
                                <div>
                                    <label
                                        htmlFor="closing_cash"
                                        className="block text-sm font-medium text-[#0F172A]"
                                    >
                                        Kas akhir di laci (Rp)
                                    </label>
                                    <input
                                        id="closing_cash"
                                        type="number"
                                        min="0"
                                        step="100"
                                        value={closeForm.data.closing_cash}
                                        onChange={(e) =>
                                            closeForm.setData('closing_cash', e.target.value)
                                        }
                                        className={inputClass}
                                        required
                                    />
                                    <InputError message={closeForm.errors.closing_cash} />
                                </div>
                                <div>
                                    <label
                                        htmlFor="close_notes"
                                        className="block text-sm font-medium text-[#0F172A]"
                                    >
                                        Catatan (opsional)
                                    </label>
                                    <input
                                        id="close_notes"
                                        type="text"
                                        maxLength="500"
                                        value={closeForm.data.notes}
                                        onChange={(e) => closeForm.setData('notes', e.target.value)}
                                        className={inputClass}
                                    />
                                    <InputError message={closeForm.errors.notes} />
                                </div>
                            </div>
                            <p className="mt-3 text-sm text-slate-600">
                                Sistem menghitung kas yang seharusnya ada dari modal awal
                                ditambah pembayaran tunai selama shift, lalu menampilkan
                                selisihnya setelah shift ditutup.
                            </p>
                            <div className="mt-4 flex gap-2">
                                <button
                                    type="submit"
                                    className={btnPrimary}
                                    disabled={closeForm.processing}
                                >
                                    Tutup Shift
                                </button>
                                <button
                                    type="button"
                                    className={btnSecondary}
                                    onClick={() => setShowClose(false)}
                                >
                                    Batal
                                </button>
                            </div>
                        </form>
                    )}
                </div>
            ) : (
                <form
                    onSubmit={submitOpen}
                    className="mb-6 rounded-md border border-slate-200 bg-white p-5 shadow-sm"
                >
                    <h3 className="text-base font-semibold text-[#0F172A]">Buka Shift</h3>
                    <p className="mt-1 text-sm text-slate-600">
                        Kasir wajib membuka shift sebelum bisa bertransaksi di halaman
                        kasir.
                    </p>
                    <div className="mt-4 grid gap-4 sm:grid-cols-3">
                        <div>
                            <label
                                htmlFor="outlet_id"
                                className="block text-sm font-medium text-[#0F172A]"
                            >
                                Outlet
                            </label>
                            <select
                                id="outlet_id"
                                value={openForm.data.outlet_id}
                                onChange={(e) => openForm.setData('outlet_id', e.target.value)}
                                className={inputClass}
                                required
                            >
                                <option value="">Pilih outlet</option>
                                {outlets.map((outlet) => (
                                    <option key={outlet.id} value={outlet.id}>
                                        {outlet.name}
                                    </option>
                                ))}
                            </select>
                            <InputError message={openForm.errors.outlet_id} />
                        </div>
                        <div>
                            <label
                                htmlFor="opening_cash"
                                className="block text-sm font-medium text-[#0F172A]"
                            >
                                Modal awal di laci (Rp)
                            </label>
                            <input
                                id="opening_cash"
                                type="number"
                                min="0"
                                step="100"
                                value={openForm.data.opening_cash}
                                onChange={(e) => openForm.setData('opening_cash', e.target.value)}
                                className={inputClass}
                                required
                            />
                            <InputError message={openForm.errors.opening_cash} />
                        </div>
                        <div>
                            <label
                                htmlFor="open_notes"
                                className="block text-sm font-medium text-[#0F172A]"
                            >
                                Catatan (opsional)
                            </label>
                            <input
                                id="open_notes"
                                type="text"
                                maxLength="500"
                                value={openForm.data.notes}
                                onChange={(e) => openForm.setData('notes', e.target.value)}
                                className={inputClass}
                            />
                            <InputError message={openForm.errors.notes} />
                        </div>
                    </div>
                    <InputError message={openForm.errors.shift} />
                    <div className="mt-4">
                        <button
                            type="submit"
                            className={btnPrimary}
                            disabled={openForm.processing}
                        >
                            Buka Shift
                        </button>
                    </div>
                </form>
            )}

            <form
                onSubmit={applyFilters}
                className="mb-5 flex flex-col gap-2 sm:flex-row sm:items-center"
            >
                <select
                    value={outletFilter}
                    onChange={(e) => setOutletFilter(e.target.value)}
                    className="min-h-[44px] rounded-md border-slate-300 shadow-sm focus:border-[#DC2626] focus:ring-[#DC2626] text-[#0F172A] text-sm"
                    aria-label="Filter outlet"
                >
                    <option value="">Semua outlet</option>
                    {outlets.map((outlet) => (
                        <option key={outlet.id} value={outlet.id}>
                            {outlet.name}
                        </option>
                    ))}
                </select>
                <select
                    value={statusFilter}
                    onChange={(e) => setStatusFilter(e.target.value)}
                    className="min-h-[44px] rounded-md border-slate-300 shadow-sm focus:border-[#DC2626] focus:ring-[#DC2626] text-[#0F172A] text-sm"
                    aria-label="Filter status"
                >
                    <option value="">Semua status</option>
                    <option value="open">Terbuka</option>
                    <option value="closed">Tertutup</option>
                </select>
                <button type="submit" className={btnSecondary}>
                    Terapkan
                </button>
            </form>

            <div className="rounded-md border border-slate-200 bg-white shadow-sm">
                <h3 className="border-b border-slate-200 px-5 py-3 text-base font-semibold text-[#0F172A]">
                    Riwayat Shift
                </h3>
                {shifts.data.length === 0 ? (
                    <p className="px-5 py-4 text-sm text-slate-500">
                        Belum ada shift.
                    </p>
                ) : (
                    <div className="overflow-x-auto">
                        <table className="w-full text-left text-sm">
                            <thead>
                                <tr className="border-b border-slate-200 text-xs uppercase text-slate-500">
                                    <th className="px-5 py-3 font-medium">Kasir</th>
                                    <th className="px-5 py-3 font-medium">Outlet</th>
                                    <th className="px-5 py-3 font-medium">Dibuka</th>
                                    <th className="px-5 py-3 font-medium">Ditutup</th>
                                    <th className="px-5 py-3 font-medium">Modal Awal</th>
                                    <th className="px-5 py-3 font-medium">Kas Seharusnya</th>
                                    <th className="px-5 py-3 font-medium">Kas Akhir</th>
                                    <th className="px-5 py-3 font-medium">Selisih</th>
                                </tr>
                            </thead>
                            <tbody>
                                {shifts.data.map((shift) => (
                                    <tr
                                        key={shift.id}
                                        className="border-b border-slate-100 last:border-0"
                                    >
                                        <td className="px-5 py-3 font-medium text-[#0F172A]">
                                            {shift.user.name}
                                        </td>
                                        <td className="px-5 py-3 text-slate-700">
                                            {shift.outlet.name}
                                        </td>
                                        <td className="px-5 py-3 text-slate-700">
                                            {formatTanggal(shift.opened_at)}
                                        </td>
                                        <td className="px-5 py-3 text-slate-700">
                                            {formatTanggal(shift.closed_at)}
                                        </td>
                                        <td className="px-5 py-3 text-slate-700">
                                            {formatRupiah(shift.opening_cash)}
                                        </td>
                                        <td className="px-5 py-3 text-slate-700">
                                            {shift.expected_cash === null
                                                ? '-'
                                                : formatRupiah(shift.expected_cash)}
                                        </td>
                                        <td className="px-5 py-3 text-slate-700">
                                            {shift.closing_cash === null
                                                ? '-'
                                                : formatRupiah(shift.closing_cash)}
                                        </td>
                                        <td
                                            className={
                                                'px-5 py-3 font-medium ' +
                                                (shift.difference === null
                                                    ? 'text-slate-700'
                                                    : Number(shift.difference) === 0
                                                      ? 'text-[#15803D]'
                                                      : 'text-[#DC2626]')
                                            }
                                        >
                                            {shift.difference === null
                                                ? shift.status === 'open'
                                                    ? 'Berjalan'
                                                    : '-'
                                                : formatRupiah(shift.difference)}
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                )}
            </div>

            <div className="mt-4">
                <Pagination links={shifts.links} />
            </div>
        </AuthenticatedLayout>
    );
}
