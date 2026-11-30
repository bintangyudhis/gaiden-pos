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
    outlet_id: '',
    name: '',
    code: '',
    address: '',
    is_active: true,
};

export default function WarehouseIndex({ warehouses, outlets, filters }) {
    const [search, setSearch] = useState(filters.search || '');
    const [showForm, setShowForm] = useState(false);
    const [editing, setEditing] = useState(null);
    const [deleting, setDeleting] = useState(null);

    const { data, setData, post, put, processing, errors, reset } =
        useForm(emptyForm);

    const submitSearch = (e) => {
        e.preventDefault();
        router.get(
            route('gudang.index'),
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

    const openEdit = (warehouse) => {
        setData({
            outlet_id: warehouse.outlet_id || '',
            name: warehouse.name,
            code: warehouse.code,
            address: warehouse.address || '',
            is_active: warehouse.is_active,
        });
        setEditing(warehouse);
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
            put(route('gudang.update', editing.id), {
                onSuccess: closeForm,
            });
        } else {
            post(route('gudang.store'), {
                onSuccess: closeForm,
            });
        }
    };

    const confirmDelete = () => {
        router.delete(route('gudang.destroy', deleting.id), {
            onSuccess: () => setDeleting(null),
        });
    };

    return (
        <AuthenticatedLayout
            header={
                <h2 className="text-xl font-semibold leading-tight text-[#0F172A]">
                    Gudang
                </h2>
            }
        >
            <Head title="Gudang" />

            <div className="mb-5 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <form onSubmit={submitSearch} className="flex gap-2">
                    <input
                        type="search"
                        value={search}
                        onChange={(e) => setSearch(e.target.value)}
                        placeholder="Cari nama gudang"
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
                                    route('gudang.index'),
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
                    Tambah Gudang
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
                                    Outlet
                                </th>
                                <th className="px-5 py-3 font-medium">
                                    Alamat
                                </th>
                                <th className="px-5 py-3 font-medium">
                                    Status
                                </th>
                                <th className="px-5 py-3 font-medium">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            {warehouses.data.length === 0 && (
                                <tr>
                                    <td
                                        colSpan="6"
                                        className="px-5 py-6 text-center text-slate-500"
                                    >
                                        Belum ada gudang.
                                    </td>
                                </tr>
                            )}
                            {warehouses.data.map((warehouse) => (
                                <tr
                                    key={warehouse.id}
                                    className="border-b border-slate-100 last:border-0"
                                >
                                    <td className="px-5 py-3 font-medium text-[#0F172A]">
                                        {warehouse.name}
                                    </td>
                                    <td className="px-5 py-3 text-slate-600">
                                        {warehouse.code}
                                    </td>
                                    <td className="px-5 py-3 text-slate-600">
                                        {warehouse.outlet?.name || '-'}
                                    </td>
                                    <td className="px-5 py-3 text-slate-600">
                                        {warehouse.address || '-'}
                                    </td>
                                    <td className="px-5 py-3">
                                        {warehouse.is_active ? (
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
                                                    openEdit(warehouse)
                                                }
                                                className="inline-flex min-h-[44px] items-center rounded-md border border-slate-300 bg-white px-3 text-sm font-medium text-[#0F172A] hover:bg-slate-50"
                                            >
                                                Ubah
                                            </button>
                                            <button
                                                type="button"
                                                onClick={() =>
                                                    setDeleting(warehouse)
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
                links={warehouses.links}
                from={warehouses.from}
                to={warehouses.to}
                total={warehouses.total}
            />

            {/* Modal tambah / ubah */}
            <Modal show={showForm} onClose={closeForm} maxWidth="2xl">
                <form onSubmit={submitForm} className="p-6">
                    <h3 className="text-lg font-semibold text-[#0F172A]">
                        {editing ? 'Ubah Gudang' : 'Tambah Gudang'}
                    </h3>

                    <div className="mt-5 grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div>
                            <label
                                htmlFor="outlet_id"
                                className="block text-sm font-medium text-slate-700"
                            >
                                Outlet
                            </label>
                            <select
                                id="outlet_id"
                                value={data.outlet_id}
                                onChange={(e) =>
                                    setData('outlet_id', e.target.value)
                                }
                                className={inputClass}
                            >
                                <option value="">Tanpa outlet</option>
                                {outlets.map((outlet) => (
                                    <option key={outlet.id} value={outlet.id}>
                                        {outlet.name}
                                    </option>
                                ))}
                            </select>
                            <InputError
                                message={errors.outlet_id}
                                className="mt-2"
                            />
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
                        Hapus gudang?
                    </h3>
                    <p className="mt-2 text-sm text-slate-600">
                        Gudang &ldquo;{deleting?.name}&rdquo; akan dihapus.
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
