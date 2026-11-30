import InputError from '@/Components/InputError';
import Modal from '@/Components/Modal';
import Pagination from '@/Components/Pagination';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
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
    name: '',
    code: '',
    address: '',
    phone: '',
    is_active: true,
};

export default function OutletIndex({ outlets, filters }) {
    const [search, setSearch] = useState(filters.search || '');
    const [showForm, setShowForm] = useState(false);
    const [editing, setEditing] = useState(null);
    const [deleting, setDeleting] = useState(null);

    const { data, setData, post, put, processing, errors, reset } =
        useForm(emptyForm);

    const submitSearch = (e) => {
        e.preventDefault();
        router.get(
            route('outlet.index'),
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

    const openEdit = (outlet) => {
        setData({
            name: outlet.name,
            code: outlet.code,
            address: outlet.address || '',
            phone: outlet.phone || '',
            is_active: outlet.is_active,
        });
        setEditing(outlet);
        setShowForm(true);
    };

    const closeForm = () => {
        setShowForm(false);
        setEditing(null);
        reset();
    };

    const submitForm = (e) => {
        e.preventDefault();

        if (editing) {
            put(route('outlet.update', editing.id), {
                onSuccess: closeForm,
            });
        } else {
            post(route('outlet.store'), {
                onSuccess: closeForm,
            });
        }
    };

    const confirmDelete = () => {
        router.delete(route('outlet.destroy', deleting.id), {
            onSuccess: () => setDeleting(null),
        });
    };

    return (
        <AuthenticatedLayout
            header={
                <h2 className="text-xl font-semibold leading-tight text-[#0F172A]">
                    Outlet
                </h2>
            }
        >
            <Head title="Outlet" />

            <div className="mb-5 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <form onSubmit={submitSearch} className="flex gap-2">
                    <input
                        type="search"
                        value={search}
                        onChange={(e) => setSearch(e.target.value)}
                        placeholder="Cari nama outlet"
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
                                    route('outlet.index'),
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
                    Tambah Outlet
                </button>
            </div>

            <div className="overflow-hidden rounded-lg border border-slate-200 bg-white">
                <div className="overflow-x-auto">
                    <table className="w-full text-left text-sm">
                        <thead>
                            <tr className="border-b border-slate-200 text-slate-500">
                                <th className="px-5 py-3 font-medium">Nama</th>
                                <th className="px-5 py-3 font-medium">Kode</th>
                                <th className="px-5 py-3 font-medium">
                                    Alamat
                                </th>
                                <th className="px-5 py-3 font-medium">
                                    Telepon
                                </th>
                                <th className="px-5 py-3 font-medium">
                                    Jumlah Gudang
                                </th>
                                <th className="px-5 py-3 font-medium">
                                    Status
                                </th>
                                <th className="px-5 py-3 font-medium">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            {outlets.data.length === 0 && (
                                <tr>
                                    <td
                                        colSpan="7"
                                        className="px-5 py-6 text-center text-slate-500"
                                    >
                                        Belum ada outlet.
                                    </td>
                                </tr>
                            )}
                            {outlets.data.map((outlet) => (
                                <tr
                                    key={outlet.id}
                                    className="border-b border-slate-100 last:border-0"
                                >
                                    <td className="px-5 py-3 font-medium text-[#0F172A]">
                                        {outlet.name}
                                    </td>
                                    <td className="px-5 py-3 text-slate-600">
                                        {outlet.code}
                                    </td>
                                    <td className="px-5 py-3 text-slate-600">
                                        {outlet.address || '-'}
                                    </td>
                                    <td className="px-5 py-3 text-slate-600">
                                        {outlet.phone || '-'}
                                    </td>
                                    <td className="px-5 py-3 text-slate-600">
                                        {outlet.warehouses_count}
                                    </td>
                                    <td className="px-5 py-3">
                                        {outlet.is_active ? (
                                            <span className="font-medium text-[#15803D]">
                                                Aktif
                                            </span>
                                        ) : (
                                            <span className="font-medium text-slate-400">
                                                Tidak aktif
                                            </span>
                                        )}
                                    </td>
                                    <td className="px-5 py-3">
                                        <div className="flex gap-2">
                                            <button
                                                type="button"
                                                onClick={() =>
                                                    openEdit(outlet)
                                                }
                                                className="inline-flex min-h-[44px] items-center rounded-md border border-slate-300 bg-white px-3 text-sm font-medium text-[#0F172A] hover:bg-slate-50"
                                            >
                                                Ubah
                                            </button>
                                            <button
                                                type="button"
                                                onClick={() =>
                                                    setDeleting(outlet)
                                                }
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
                links={outlets.links}
                from={outlets.from}
                to={outlets.to}
                total={outlets.total}
            />

            {/* Modal tambah / ubah */}
            <Modal show={showForm} onClose={closeForm} maxWidth="2xl">
                <form onSubmit={submitForm} className="p-6">
                    <h3 className="text-lg font-semibold text-[#0F172A]">
                        {editing ? 'Ubah Outlet' : 'Tambah Outlet'}
                    </h3>

                    <div className="mt-5 grid grid-cols-1 gap-4 sm:grid-cols-2">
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
                                onChange={(e) =>
                                    setData('name', e.target.value)
                                }
                                className={inputClass}
                            />
                            <InputError
                                message={errors.name}
                                className="mt-2"
                            />
                        </div>

                        <div>
                            <label
                                htmlFor="code"
                                className="block text-sm font-medium text-slate-700"
                            >
                                Kode
                            </label>
                            <input
                                id="code"
                                type="text"
                                value={data.code}
                                onChange={(e) =>
                                    setData('code', e.target.value)
                                }
                                className={inputClass}
                            />
                            <InputError
                                message={errors.code}
                                className="mt-2"
                            />
                        </div>

                        <div>
                            <label
                                htmlFor="phone"
                                className="block text-sm font-medium text-slate-700"
                            >
                                Telepon
                            </label>
                            <input
                                id="phone"
                                type="tel"
                                value={data.phone}
                                onChange={(e) =>
                                    setData('phone', e.target.value)
                                }
                                className={inputClass}
                            />
                            <InputError
                                message={errors.phone}
                                className="mt-2"
                            />
                        </div>
                    </div>

                    <div className="mt-4">
                        <label
                            htmlFor="address"
                            className="block text-sm font-medium text-slate-700"
                        >
                            Alamat
                        </label>
                        <textarea
                            id="address"
                            value={data.address}
                            onChange={(e) =>
                                setData('address', e.target.value)
                            }
                            rows="3"
                            className={inputClass}
                        />
                        <InputError
                            message={errors.address}
                            className="mt-2"
                        />
                    </div>

                    <div className="mt-4">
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
                        <InputError
                            message={errors.is_active}
                            className="mt-2"
                        />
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
                        Hapus outlet?
                    </h3>
                    <p className="mt-2 text-sm text-slate-600">
                        Outlet &ldquo;{deleting?.name}&rdquo; akan dihapus.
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
