<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class RolePermissionSeeder extends Seeder
{
    public function run(): void
    {
        $permissions = [
            'dashboard-access',
            'kategori-kelola',
            'satuan-kelola',
            'produk-kelola',
            'pelanggan-kelola',
            'supplier-kelola',
            'outlet-kelola',
            'gudang-kelola',
            'kasir-akses',
            'penjualan-lihat',
            'penjualan-batalkan',
            'stok-lihat',
            'transfer-kelola',
            'opname-kelola',
            'pembelian-lihat',
            'pembelian-kelola',
            'hutang-kelola',
            'promo-lihat',
            'promo-kelola',
            'laporan-lihat',
            'pengguna-kelola',
            'shift-akses',
            'log-lihat',
        ];

        foreach ($permissions as $name) {
            Permission::firstOrCreate(['name' => $name]);
        }

        $owner = Role::firstOrCreate(['name' => 'owner']);
        $owner->syncPermissions($permissions);

        $admin = Role::firstOrCreate(['name' => 'admin']);
        $admin->syncPermissions([
            'dashboard-access',
            'kategori-kelola',
            'satuan-kelola',
            'produk-kelola',
            'pelanggan-kelola',
            'supplier-kelola',
            'outlet-kelola',
            'gudang-kelola',
            'kasir-akses',
            'penjualan-lihat',
            'penjualan-batalkan',
            'stok-lihat',
            'transfer-kelola',
            'opname-kelola',
            'pembelian-lihat',
            'pembelian-kelola',
            'hutang-kelola',
            'promo-lihat',
            'promo-kelola',
            'laporan-lihat',
            'shift-akses',
            'log-lihat',
        ]);

        $kasir = Role::firstOrCreate(['name' => 'kasir']);
        $kasir->syncPermissions([
            'dashboard-access',
            'kasir-akses',
            'penjualan-lihat',
            'stok-lihat',
            'pelanggan-kelola',
            'shift-akses',
        ]);
    }
}
