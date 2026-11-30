<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        $accounts = [
            ['name' => 'Pemilik Toko', 'email' => 'owner@gaidenpos.test', 'role' => 'owner'],
            ['name' => 'Admin Toko', 'email' => 'admin@gaidenpos.test', 'role' => 'admin'],
            ['name' => 'Kasir Toko', 'email' => 'kasir@gaidenpos.test', 'role' => 'kasir'],
        ];

        foreach ($accounts as $account) {
            $user = User::firstOrCreate(
                ['email' => $account['email']],
                [
                    'name' => $account['name'],
                    'password' => Hash::make('password'),
                    'email_verified_at' => now(),
                ],
            );
            $user->assignRole($account['role']);
        }
    }
}
