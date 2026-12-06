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

const ROLE_LABELS = {
    owner: 'Pemilik',
    admin: 'Admin',
    kasir: 'Kasir',
};

function roleLabel(role) {
    return ROLE_LABELS[role] || role;
}

const emptyForm = {
    name: '',
    email: '',
    password: '',
    password_confirmation: '',
    role: 'kasir',
    outlet_id: '',
};

export default function PenggunaIndex({ users, roles, outlets }) {
    const [showForm, setShowForm] = useState(false);
    const [editing, setEditing] = useState(null);
    const [deleting, setDeleting] = useState(null);

    const { data, setData, post, put, processing, errors, reset } =
        useForm(emptyForm);
    const editForm = useForm({ role: 'kasir', outlet_id: '' });

    const openCreate = () => {
        reset();
        setData(emptyForm);
        setEditing(null);
        setShowForm(true);
    };

    const openEdit = (user) => {
        editForm.setData({
            role: user.roles[0]?.name || 'kasir',
            outlet_id: user.outlet_id ? String(user.outlet_id) : '',
        });
        setEditing(user);
    };

    const closeForm = () => {
        setShowForm(false);
        setEditing(null);
        reset();
    };

    const submitCreate = (e) => {
        e.preventDefault();
        post(route('pengguna.store'), {
            onSuccess: closeForm,
        });
    };

    const submitEdit = (e) => {
        e.preventDefault();
        editForm.put(route('pengguna.update', editing.id), {
            onSuccess: () => setEditing(null),
        });
    };

    const confirmDelete = () => {
        router.delete(route('pengguna.destroy', deleting.id), {
            onSuccess: () => setDeleting(null),
        });
    };

    return (
        <AuthenticatedLayout
            header={
                <h2 className="text-xl font-semibold leading-tight text-[#0F172A]">
                    Pengguna
                </h2>
            }
        >
            <Head title="Pengguna" />

            <div className="mb-5 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <p className="text-sm text-slate-600">
                    Hanya pemilik yang bisa menambah, mengubah peran dan outlet,
                    atau menghapus pengguna. Perubahan peran dan outlet tercatat
                    di Log Aktivitas.
                </p>
                <button type="button" className={btnPrimary} onClick={openCreate}>
                    Tambah Pengguna
                </button>
            </div>

            <div className="rounded-md border border-slate-200 bg-white shadow-sm">
                {users.data.length === 0 ? (
                    <p className="px-5 py-4 text-sm text-slate-500">
                        Belum ada pengguna.
                    </p>
                ) : (
                    <div className="overflow-x-auto">
                        <table className="w-full text-left text-sm">
                            <thead>
                                <tr className="border-b border-slate-200 text-xs uppercase text-slate-500">
                                    <th className="px-5 py-3 font-medium">Nama</th>
                                    <th className="px-5 py-3 font-medium">Email</th>
                                    <th className="px-5 py-3 font-medium">Peran</th>
                                    <th className="px-5 py-3 font-medium">Outlet</th>
                                    <th className="px-5 py-3 font-medium">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                {users.data.map((user) => (
                                    <tr
                                        key={user.id}
                                        className="border-b border-slate-100 last:border-0"
                                    >
                                        <td className="px-5 py-3 font-medium text-[#0F172A]">
                                            {user.name}
                                        </td>
                                        <td className="px-5 py-3 text-slate-700">{user.email}</td>
                                        <td className="px-5 py-3 text-slate-700">
                                            {user.roles.map((role) => roleLabel(role.name)).join(', ') ||
                                                '-'}
                                        </td>
                                        <td className="px-5 py-3 text-slate-700">
                                            {user.outlet ? user.outlet.name : 'Semua outlet'}
                                        </td>
                                        <td className="px-5 py-3">
                                            <div className="flex gap-2">
                                                <button
                                                    type="button"
                                                    className={btnSecondary}
                                                    onClick={() => openEdit(user)}
                                                >
                                                    Ubah
                                                </button>
                                                <button
                                                    type="button"
                                                    className={btnSecondary}
                                                    onClick={() => setDeleting(user)}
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
                )}
            </div>

            <div className="mt-4">
                <Pagination links={users.links} />
            </div>

            <Modal show={showForm} onClose={closeForm}>
                <form onSubmit={submitCreate} className="p-6">
                    <h3 className="text-lg font-semibold text-[#0F172A]">
                        Tambah Pengguna
                    </h3>
                    <div className="mt-4 space-y-4">
                        <div>
                            <label
                                htmlFor="name"
                                className="block text-sm font-medium text-[#0F172A]"
                            >
                                Nama
                            </label>
                            <input
                                id="name"
                                type="text"
                                value={data.name}
                                onChange={(e) => setData('name', e.target.value)}
                                className={inputClass}
                                required
                            />
                            <InputError message={errors.name} />
                        </div>
                        <div>
                            <label
                                htmlFor="email"
                                className="block text-sm font-medium text-[#0F172A]"
                            >
                                Email
                            </label>
                            <input
                                id="email"
                                type="email"
                                value={data.email}
                                onChange={(e) => setData('email', e.target.value)}
                                className={inputClass}
                                required
                            />
                            <InputError message={errors.email} />
                        </div>
                        <div>
                            <label
                                htmlFor="password"
                                className="block text-sm font-medium text-[#0F172A]"
                            >
                                Kata sandi (minimal 8 karakter)
                            </label>
                            <input
                                id="password"
                                type="password"
                                value={data.password}
                                onChange={(e) => setData('password', e.target.value)}
                                className={inputClass}
                                required
                            />
                            <InputError message={errors.password} />
                        </div>
                        <div>
                            <label
                                htmlFor="password_confirmation"
                                className="block text-sm font-medium text-[#0F172A]"
                            >
                                Ulangi kata sandi
                            </label>
                            <input
                                id="password_confirmation"
                                type="password"
                                value={data.password_confirmation}
                                onChange={(e) =>
                                    setData('password_confirmation', e.target.value)
                                }
                                className={inputClass}
                                required
                            />
                        </div>
                        <div>
                            <label
                                htmlFor="role"
                                className="block text-sm font-medium text-[#0F172A]"
                            >
                                Peran
                            </label>
                            <select
                                id="role"
                                value={data.role}
                                onChange={(e) => setData('role', e.target.value)}
                                className={inputClass}
                            >
                                {roles.map((role) => (
                                    <option key={role.id} value={role.name}>
                                        {roleLabel(role.name)}
                                    </option>
                                ))}
                            </select>
                            <InputError message={errors.role} />
                        </div>
                        <div>
                            <label
                                htmlFor="outlet_id"
                                className="block text-sm font-medium text-[#0F172A]"
                            >
                                Outlet asal (kosongkan bila boleh semua outlet)
                            </label>
                            <select
                                id="outlet_id"
                                value={data.outlet_id}
                                onChange={(e) => setData('outlet_id', e.target.value)}
                                className={inputClass}
                            >
                                <option value="">Semua outlet</option>
                                {outlets.map((outlet) => (
                                    <option key={outlet.id} value={outlet.id}>
                                        {outlet.name}
                                    </option>
                                ))}
                            </select>
                            <InputError message={errors.outlet_id} />
                        </div>
                    </div>
                    <div className="mt-6 flex justify-end gap-2">
                        <button type="button" className={btnSecondary} onClick={closeForm}>
                            Batal
                        </button>
                        <button type="submit" className={btnPrimary} disabled={processing}>
                            Simpan
                        </button>
                    </div>
                </form>
            </Modal>

            <Modal show={!!editing} onClose={() => setEditing(null)}>
                <form onSubmit={submitEdit} className="p-6">
                    <h3 className="text-lg font-semibold text-[#0F172A]">
                        Ubah {editing?.name}
                    </h3>
                    <div className="mt-4 space-y-4">
                        <div>
                            <label
                                htmlFor="edit_role"
                                className="block text-sm font-medium text-[#0F172A]"
                            >
                                Peran
                            </label>
                            <select
                                id="edit_role"
                                value={editForm.data.role}
                                onChange={(e) => editForm.setData('role', e.target.value)}
                                className={inputClass}
                            >
                                {roles.map((role) => (
                                    <option key={role.id} value={role.name}>
                                        {roleLabel(role.name)}
                                    </option>
                                ))}
                            </select>
                            <InputError message={editForm.errors.role} />
                        </div>
                        <div>
                            <label
                                htmlFor="edit_outlet_id"
                                className="block text-sm font-medium text-[#0F172A]"
                            >
                                Outlet asal (kosongkan bila boleh semua outlet)
                            </label>
                            <select
                                id="edit_outlet_id"
                                value={editForm.data.outlet_id}
                                onChange={(e) => editForm.setData('outlet_id', e.target.value)}
                                className={inputClass}
                            >
                                <option value="">Semua outlet</option>
                                {outlets.map((outlet) => (
                                    <option key={outlet.id} value={outlet.id}>
                                        {outlet.name}
                                    </option>
                                ))}
                            </select>
                            <InputError message={editForm.errors.outlet_id} />
                        </div>
                    </div>
                    <div className="mt-6 flex justify-end gap-2">
                        <button
                            type="button"
                            className={btnSecondary}
                            onClick={() => setEditing(null)}
                        >
                            Batal
                        </button>
                        <button
                            type="submit"
                            className={btnPrimary}
                            disabled={editForm.processing}
                        >
                            Simpan
                        </button>
                    </div>
                </form>
            </Modal>

            <Modal show={!!deleting} onClose={() => setDeleting(null)}>
                <div className="p-6">
                    <h3 className="text-lg font-semibold text-[#0F172A]">
                        Hapus {deleting?.name}?
                    </h3>
                    <p className="mt-2 text-sm text-slate-600">
                        Pengguna yang dihapus tidak bisa masuk lagi. Riwayat
                        penjualan dan log aktivitasnya tetap tersimpan.
                    </p>
                    <div className="mt-6 flex justify-end gap-2">
                        <button
                            type="button"
                            className={btnSecondary}
                            onClick={() => setDeleting(null)}
                        >
                            Batal
                        </button>
                        <button type="button" className={btnPrimary} onClick={confirmDelete}>
                            Hapus
                        </button>
                    </div>
                </div>
            </Modal>
        </AuthenticatedLayout>
    );
}
