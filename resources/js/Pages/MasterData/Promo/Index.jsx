import InputError from '@/Components/InputError';
import Modal from '@/Components/Modal';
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

const btnDanger =
    'inline-flex min-h-[44px] items-center justify-center rounded-md bg-[#DC2626] px-5 py-2 text-sm font-semibold text-white hover:bg-red-700 disabled:opacity-50';

const emptyForm = {
    code: '',
    name: '',
    type: 'persen',
    value: '',
    min_purchase: 0,
    max_discount: '',
    starts_at: '',
    ends_at: '',
    usage_limit: '',
    is_active: true,
    is_member_only: false,
};

function toLocalInput(value) {
    if (!value) return '';
    const date = new Date(value);
    const pad = (n) => String(n).padStart(2, '0');
    return `${date.getFullYear()}-${pad(date.getMonth() + 1)}-${pad(date.getDate())}T${pad(date.getHours())}:${pad(date.getMinutes())}`;
}

function formatDate(value) {
    if (!value) return '-';
    return new Date(value).toLocaleDateString('id-ID', {
        day: '2-digit',
        month: 'short',
        year: 'numeric',
    });
}

export default function PromoIndex({ promos, filters }) {
    const [search, setSearch] = useState(filters.search || '');
    const [showForm, setShowForm] = useState(false);
    const [editing, setEditing] = useState(null);
    const [deleting, setDeleting] = useState(null);

    const { data, setData, post, put, processing, errors, reset } =
        useForm(emptyForm);

    const submitSearch = (e) => {
        e.preventDefault();
        router.get(
            route('promo.index'),
            search ? { search } : {},
            { preserveState: true, replace: true },
        );
    };

    const openCreate = () => {
        reset();
        setData(emptyForm);
        setEditing(null);
        setShowForm(true);
    };

    const openEdit = (promo) => {
        setData({
            code: promo.code,
            name: promo.name,
            type: promo.type,
            value: promo.value,
            min_purchase: promo.min_purchase,
            max_discount: promo.max_discount ?? '',
            starts_at: toLocalInput(promo.starts_at),
            ends_at: toLocalInput(promo.ends_at),
            usage_limit: promo.usage_limit ?? '',
            is_active: promo.is_active,
            is_member_only: promo.is_member_only,
        });
        setEditing(promo);
        setShowForm(true);
    };

    const closeForm = () => {
        setShowForm(false);
        setEditing(null);
        reset();
    };

    const submitForm = (e) => {
        e.preventDefault();

        const payload = {
            ...data,
            value: Number(data.value) || 0,
            min_purchase: Number(data.min_purchase) || 0,
            max_discount: data.max_discount === '' ? null : Number(data.max_discount),
            usage_limit: data.usage_limit === '' ? null : Number(data.usage_limit),
            starts_at: data.starts_at || null,
            ends_at: data.ends_at || null,
        };

        const options = { onSuccess: closeForm };

        if (editing) {
            put(route('promo.update', editing.id), { ...options, data: payload });
        } else {
            post(route('promo.store'), { ...options, data: payload });
        }
    };

    const confirmDelete = () => {
        router.delete(route('promo.destroy', deleting.id), {
            onSuccess: () => setDeleting(null),
        });
    };

    return (
        <AuthenticatedLayout
            header={
                <h2 className="text-xl font-semibold leading-tight text-[#0F172A]">
                    Promo
                </h2>
            }
        >
            <Head title="Promo" />

            <div className="mb-5 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <form onSubmit={submitSearch} className="flex gap-2">
                    <input
                        type="search"
                        value={search}
                        onChange={(e) => setSearch(e.target.value)}
                        placeholder="Cari kode atau nama promo"
                        className="min-h-[44px] w-full rounded-md border-slate-300 shadow-sm focus:border-[#DC2626] focus:ring-[#DC2626] text-[#0F172A] sm:w-72"
                    />
                    <button type="submit" className={btnSecondary}>
                        Cari
                    </button>
                    {filters.search && (
                        <button
                            type="button"
                            onClick={() => {
                                setSearch('');
                                router.get(
                                    route('promo.index'),
                                    {},
                                    { preserveState: true, replace: true },
                                );
                            }}
                            className={btnSecondary}
                        >
                            Reset
                        </button>
                    )}
                </form>

                <button type="button" onClick={openCreate} className={btnPrimary}>
                    Tambah Promo
                </button>
            </div>

            <div className="overflow-hidden rounded-lg border border-slate-200 bg-white">
                <div className="overflow-x-auto">
                    <table className="w-full text-left text-sm">
                        <thead>
                            <tr className="border-b border-slate-200 text-slate-500">
                                <th className="px-5 py-3 font-medium">Kode</th>
                                <th className="px-5 py-3 font-medium">Nama</th>
                                <th className="px-5 py-3 font-medium">Diskon</th>
                                <th className="px-5 py-3 font-medium">Min. Belanja</th>
                                <th className="px-5 py-3 font-medium">Berlaku</th>
                                <th className="px-5 py-3 font-medium">Terpakai</th>
                                <th className="px-5 py-3 font-medium">Status</th>
                                <th className="px-5 py-3 font-medium">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            {promos.data.length === 0 && (
                                <tr>
                                    <td
                                        colSpan="8"
                                        className="px-5 py-6 text-center text-slate-500"
                                    >
                                        Belum ada promo.
                                    </td>
                                </tr>
                            )}
                            {promos.data.map((promo) => (
                                <tr
                                    key={promo.id}
                                    className="border-b border-slate-100 last:border-0"
                                >
                                    <td className="px-5 py-3 font-medium text-[#0F172A]">
                                        {promo.code}
                                        {promo.is_member_only && (
                                            <span className="ml-2 rounded-full bg-amber-100 px-2 py-0.5 text-xs font-semibold text-amber-800">
                                                Member
                                            </span>
                                        )}
                                    </td>
                                    <td className="px-5 py-3 text-slate-600">
                                        {promo.name}
                                    </td>
                                    <td className="px-5 py-3 text-slate-600">
                                        {promo.type === 'persen'
                                            ? `${Number(promo.value)}%${promo.max_discount ? ' (maks ' + formatRupiah(promo.max_discount) + ')' : ''}`
                                            : formatRupiah(promo.value)}
                                    </td>
                                    <td className="px-5 py-3 text-slate-600">
                                        {formatRupiah(promo.min_purchase)}
                                    </td>
                                    <td className="px-5 py-3 text-slate-600">
                                        {formatDate(promo.starts_at)} -{' '}
                                        {formatDate(promo.ends_at)}
                                    </td>
                                    <td className="px-5 py-3 text-slate-600">
                                        {promo.used_count}
                                        {promo.usage_limit
                                            ? ` / ${promo.usage_limit}`
                                            : ''}
                                    </td>
                                    <td className="px-5 py-3">
                                        {promo.is_active ? (
                                            <span className="font-medium text-[#15803D]">
                                                Aktif
                                            </span>
                                        ) : (
                                            <span className="font-medium text-slate-400">
                                                Nonaktif
                                            </span>
                                        )}
                                    </td>
                                    <td className="px-5 py-3">
                                        <div className="flex gap-2">
                                            <button
                                                type="button"
                                                onClick={() => openEdit(promo)}
                                                className="inline-flex min-h-[44px] items-center rounded-md border border-slate-300 bg-white px-3 text-sm font-medium text-[#0F172A] hover:bg-slate-50"
                                            >
                                                Ubah
                                            </button>
                                            <button
                                                type="button"
                                                onClick={() => setDeleting(promo)}
                                                className="inline-flex min-h-[44px] items-center rounded-md border border-red-200 bg-white px-3 text-sm font-medium text-[#DC2626] hover:bg-red-50"
                                            >
                                                Hapus
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                </div>
            </div>

            <Pagination
                links={promos.links}
                from={promos.from}
                to={promos.to}
                total={promos.total}
            />

            {/* Modal tambah / ubah */}
            <Modal show={showForm} onClose={closeForm} maxWidth="2xl">
                <form onSubmit={submitForm} className="p-6">
                    <h3 className="text-lg font-semibold text-[#0F172A]">
                        {editing ? 'Ubah Promo' : 'Tambah Promo'}
                    </h3>

                    <div className="mt-5 grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div>
                            <label
                                htmlFor="code"
                                className="block text-sm font-medium text-slate-700"
                            >
                                Kode (huruf dan angka, tanpa spasi)
                            </label>
                            <input
                                id="code"
                                type="text"
                                value={data.code}
                                onChange={(e) =>
                                    setData('code', e.target.value.toUpperCase())
                                }
                                maxLength="20"
                                className={inputClass}
                            />
                            <InputError message={errors.code} className="mt-2" />
                        </div>

                        <div>
                            <label
                                htmlFor="name"
                                className="block text-sm font-medium text-slate-700"
                            >
                                Nama
                            </label>
                            <input
                                id="name"
                                type="text"
                                value={data.name}
                                onChange={(e) => setData('name', e.target.value)}
                                className={inputClass}
                            />
                            <InputError message={errors.name} className="mt-2" />
                        </div>

                        <div>
                            <label
                                htmlFor="type"
                                className="block text-sm font-medium text-slate-700"
                            >
                                Jenis diskon
                            </label>
                            <select
                                id="type"
                                value={data.type}
                                onChange={(e) => setData('type', e.target.value)}
                                className={inputClass}
                            >
                                <option value="persen">Persen (%)</option>
                                <option value="nominal">Nominal (Rp)</option>
                            </select>
                            <InputError message={errors.type} className="mt-2" />
                        </div>

                        <div>
                            <label
                                htmlFor="value"
                                className="block text-sm font-medium text-slate-700"
                            >
                                {data.type === 'persen' ? 'Nilai (%)' : 'Nilai (Rp)'}
                            </label>
                            <input
                                id="value"
                                type="number"
                                min="0"
                                step="any"
                                value={data.value}
                                onChange={(e) => setData('value', e.target.value)}
                                className={inputClass}
                            />
                            <InputError message={errors.value} className="mt-2" />
                        </div>

                        <div>
                            <label
                                htmlFor="min_purchase"
                                className="block text-sm font-medium text-slate-700"
                            >
                                Min. belanja (Rp)
                            </label>
                            <input
                                id="min_purchase"
                                type="number"
                                min="0"
                                step="any"
                                value={data.min_purchase}
                                onChange={(e) =>
                                    setData('min_purchase', e.target.value)
                                }
                                className={inputClass}
                            />
                            <InputError
                                message={errors.min_purchase}
                                className="mt-2"
                            />
                        </div>

                        <div>
                            <label
                                htmlFor="max_discount"
                                className="block text-sm font-medium text-slate-700"
                            >
                                Maks. diskon (Rp, khusus persen, kosong = tanpa batas)
                            </label>
                            <input
                                id="max_discount"
                                type="number"
                                min="0"
                                step="any"
                                value={data.max_discount}
                                onChange={(e) =>
                                    setData('max_discount', e.target.value)
                                }
                                className={inputClass}
                            />
                            <InputError
                                message={errors.max_discount}
                                className="mt-2"
                            />
                        </div>

                        <div>
                            <label
                                htmlFor="starts_at"
                                className="block text-sm font-medium text-slate-700"
                            >
                                Berlaku mulai (kosong = langsung berlaku)
                            </label>
                            <input
                                id="starts_at"
                                type="datetime-local"
                                value={data.starts_at}
                                onChange={(e) =>
                                    setData('starts_at', e.target.value)
                                }
                                className={inputClass}
                            />
                            <InputError
                                message={errors.starts_at}
                                className="mt-2"
                            />
                        </div>

                        <div>
                            <label
                                htmlFor="ends_at"
                                className="block text-sm font-medium text-slate-700"
                            >
                                Berlaku sampai (kosong = tanpa batas)
                            </label>
                            <input
                                id="ends_at"
                                type="datetime-local"
                                value={data.ends_at}
                                onChange={(e) =>
                                    setData('ends_at', e.target.value)
                                }
                                className={inputClass}
                            />
                            <InputError message={errors.ends_at} className="mt-2" />
                        </div>

                        <div>
                            <label
                                htmlFor="usage_limit"
                                className="block text-sm font-medium text-slate-700"
                            >
                                Kuota pakai (kosong = tanpa batas)
                            </label>
                            <input
                                id="usage_limit"
                                type="number"
                                min="1"
                                step="1"
                                value={data.usage_limit}
                                onChange={(e) =>
                                    setData('usage_limit', e.target.value)
                                }
                                className={inputClass}
                            />
                            <InputError
                                message={errors.usage_limit}
                                className="mt-2"
                            />
                        </div>
                    </div>

                    <div className="mt-4 flex flex-col gap-2 sm:flex-row">
                        <label className="flex min-h-[44px] items-center gap-2">
                            <input
                                type="checkbox"
                                checked={data.is_active}
                                onChange={(e) =>
                                    setData('is_active', e.target.checked)
                                }
                                className="h-5 w-5 rounded border-slate-300 accent-[#DC2626]"
                            />
                            <span className="text-sm font-medium text-slate-700">
                                Aktif
                            </span>
                        </label>
                        <label className="flex min-h-[44px] items-center gap-2 sm:ml-6">
                            <input
                                type="checkbox"
                                checked={data.is_member_only}
                                onChange={(e) =>
                                    setData('is_member_only', e.target.checked)
                                }
                                className="h-5 w-5 rounded border-slate-300 accent-[#DC2626]"
                            />
                            <span className="text-sm font-medium text-slate-700">
                                Khusus member
                            </span>
                        </label>
                    </div>

                    <div className="mt-6 flex justify-end gap-2">
                        <button
                            type="button"
                            onClick={closeForm}
                            className={btnSecondary}
                        >
                            Batal
                        </button>
                        <button
                            type="submit"
                            disabled={processing}
                            className={btnPrimary}
                        >
                            Simpan
                        </button>
                    </div>
                </form>
            </Modal>

            {/* Modal konfirmasi hapus */}
            <Modal
                show={deleting !== null}
                onClose={() => setDeleting(null)}
                maxWidth="md"
            >
                <div className="p-6">
                    <h3 className="text-lg font-semibold text-[#0F172A]">
                        Hapus promo?
                    </h3>
                    <p className="mt-2 text-sm text-slate-600">
                        Promo &ldquo;{deleting?.code}&rdquo; akan dihapus.
                        Tindakan ini tidak bisa dibatalkan.
                    </p>
                    <div className="mt-6 flex justify-end gap-2">
                        <button
                            type="button"
                            onClick={() => setDeleting(null)}
                            className={btnSecondary}
                        >
                            Batal
                        </button>
                        <button
                            type="button"
                            onClick={confirmDelete}
                            className={btnDanger}
                        >
                            Hapus
                        </button>
                    </div>
                </div>
            </Modal>
        </AuthenticatedLayout>
    );
}
