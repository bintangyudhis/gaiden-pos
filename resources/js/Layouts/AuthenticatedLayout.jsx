import { Link, usePage } from '@inertiajs/react';
import { useState } from 'react';

const NAV_ITEMS = [
    { label: 'Dasbor', href: 'dashboard', pattern: 'dashboard' },
    { label: 'Kasir', href: 'kasir.index', pattern: 'kasir.*' },
    { label: 'Shift', href: 'shift.index', pattern: 'shift.*', permission: 'shift-akses' },
    { label: 'Penjualan', href: 'penjualan.index', pattern: 'penjualan.*' },
    { label: 'Produk', href: 'produk.index', pattern: 'produk.*' },
    { label: 'Kategori', href: 'kategori.index', pattern: 'kategori.*' },
    { label: 'Satuan', href: 'satuan.index', pattern: 'satuan.*' },
    { label: 'Pelanggan', href: 'pelanggan.index', pattern: 'pelanggan.*' },
    { label: 'Promo', href: 'promo.index', pattern: 'promo.*' },
    { label: 'Pemasok', href: 'pemasok.index', pattern: 'pemasok.*' },
    { label: 'Outlet', href: 'outlet.index', pattern: 'outlet.*' },
    { label: 'Gudang', href: 'gudang.index', pattern: 'gudang.*' },
    { label: 'Stok', href: 'stok.index', pattern: 'stok.*' },
    { label: 'Transfer Stok', href: 'transfer.index', pattern: 'transfer.*' },
    { label: 'Opname', href: 'opname.index', pattern: 'opname.*' },
    { label: 'Pembelian', href: 'pembelian.index', pattern: 'pembelian.*' },
    { label: 'Hutang Pemasok', href: 'hutang.index', pattern: 'hutang.*' },
    { label: 'Laporan', href: 'laporan.index', pattern: 'laporan.*' },
    { label: 'Log Aktivitas', href: 'log.index', pattern: 'log.*', permission: 'log-lihat' },
    { label: 'Pengguna', href: 'pengguna.index', pattern: 'pengguna.*', permission: 'pengguna-kelola' },
];

function SidebarContent({ onNavigate }) {
    const { auth } = usePage().props;
    const permissions = auth.permissions || [];
    const visibleItems = NAV_ITEMS.filter(
        (item) => !item.permission || permissions.includes(item.permission),
    );

    return (
        <div className="flex h-full flex-col bg-[#0F172A]">
            <div className="flex h-16 items-center border-b border-slate-700 px-5">
                <Link
                    href={route('dashboard')}
                    onClick={onNavigate}
                    className="text-lg font-bold tracking-wide text-white"
                >
                    Gaiden POS
                </Link>
            </div>

            <nav className="flex-1 overflow-y-auto px-3 py-4">
                <ul className="space-y-1">
                    {visibleItems.map((item) => {
                        const active = route().current(item.pattern);

                        return (
                            <li key={item.href}>
                                <Link
                                    href={route(item.href)}
                                    onClick={onNavigate}
                                    className={
                                        'flex min-h-[44px] items-center rounded-md border-l-4 px-4 text-sm font-medium ' +
                                        (active
                                            ? 'border-[#DC2626] bg-slate-800 text-white'
                                            : 'border-transparent text-slate-400 hover:bg-slate-800 hover:text-white')
                                    }
                                >
                                    {item.label}
                                </Link>
                            </li>
                        );
                    })}
                </ul>
            </nav>

            <div className="border-t border-slate-700 px-5 py-4">
                <p className="text-xs text-slate-500">
                    Gaiden POS &middot; Kasir &amp; stok toko
                </p>
            </div>
        </div>
    );
}

export default function AuthenticatedLayout({ header, children }) {
    const { auth, flash } = usePage().props;
    const user = auth.user;
    const [sidebarOpen, setSidebarOpen] = useState(false);

    const success = flash?.success || usePage().props.success;
    const error = flash?.error || usePage().props.error;

    return (
        <div className="min-h-screen bg-[#F8FAFC]">
            {/* Sidebar desktop */}
            <aside className="fixed inset-y-0 left-0 z-30 hidden w-64 lg:block">
                <SidebarContent />
            </aside>

            {/* Sidebar HP */}
            {sidebarOpen && (
                <div
                    className="fixed inset-0 z-40 bg-black/50 lg:hidden"
                    onClick={() => setSidebarOpen(false)}
                />
            )}
            <aside
                className={
                    'fixed inset-y-0 left-0 z-50 w-64 transition-transform duration-200 lg:hidden ' +
                    (sidebarOpen ? 'translate-x-0' : '-translate-x-full')
                }
            >
                <SidebarContent onNavigate={() => setSidebarOpen(false)} />
            </aside>

            <div className="lg:pl-64">
                {/* Bar atas */}
                <header className="sticky top-0 z-20 border-b border-slate-200 bg-white">
                    <div className="flex h-16 items-center justify-between gap-3 px-4 sm:px-6">
                        <div className="flex items-center gap-3">
                            <button
                                type="button"
                                onClick={() => setSidebarOpen(true)}
                                className="inline-flex min-h-[44px] min-w-[44px] items-center justify-center rounded-md text-slate-700 hover:bg-slate-100 lg:hidden"
                                aria-label="Buka menu"
                            >
                                <svg
                                    className="h-6 w-6"
                                    stroke="currentColor"
                                    fill="none"
                                    viewBox="0 0 24 24"
                                >
                                    <path
                                        strokeLinecap="round"
                                        strokeLinejoin="round"
                                        strokeWidth="2"
                                        d="M4 6h16M4 12h16M4 18h16"
                                    />
                                </svg>
                            </button>
                            <span className="text-base font-bold text-[#0F172A] lg:hidden">
                                Gaiden POS
                            </span>
                        </div>

                        <div className="flex min-h-[44px] items-center gap-4">
                            <span className="hidden text-sm font-medium text-[#0F172A] sm:block">
                                {user.name}
                            </span>
                            <Link
                                href={route('profile.edit')}
                                className="inline-flex min-h-[44px] items-center rounded-md px-2 text-sm font-medium text-slate-600 hover:text-[#0F172A]"
                            >
                                Profil
                            </Link>
                            <Link
                                href={route('logout')}
                                method="post"
                                as="button"
                                className="inline-flex min-h-[44px] items-center rounded-md bg-[#DC2626] px-4 text-sm font-semibold text-white hover:bg-red-700"
                            >
                                Keluar
                            </Link>
                        </div>
                    </div>
                </header>

                {header && (
                    <div className="border-b border-slate-200 bg-white">
                        <div className="mx-auto max-w-7xl px-4 py-5 sm:px-6 lg:px-8">
                            {header}
                        </div>
                    </div>
                )}

                <main className="mx-auto max-w-7xl px-4 py-6 sm:px-6 lg:px-8">
                    {success && (
                        <div className="mb-5 rounded-md border border-green-700/30 bg-green-50 px-4 py-3 text-sm font-medium text-[#15803D]">
                            {success}
                        </div>
                    )}

                    {error && (
                        <div className="mb-5 rounded-md border border-red-600/30 bg-red-50 px-4 py-3 text-sm font-medium text-[#DC2626]">
                            {error}
                        </div>
                    )}

                    {children}
                </main>
            </div>
        </div>
    );
}
