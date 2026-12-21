<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\User;
use App\Models\Store;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Setup Roles & Permissions
        $this->call(RolesAndPermissionsSeeder::class);

        // 2. Create Default Outlet
        $store = Store::firstOrCreate(
            ['name' => 'Tave Cafe & Resto'],
            [
                'address' => 'Jl. Kemang Raya No. 24, Jakarta Selatan',
                'phone' => '081234567890',
                'is_active' => true,
            ]
        );

        // 3. Create Super Admin (Owner)
        $owner = User::updateOrCreate(
            ['email' => 'owner@nusaindah.com'],
            [
                'store_id' => $store->id,
                'name' => 'Owner Toko',
                'password' => Hash::make('password123'),
            ]
        );
        $owner->assignRole('Owner');

        // 4. Create Admin
        $admin = User::updateOrCreate(
            ['email' => 'admin@nusaindah.com'],
            [
                'store_id' => $store->id,
                'name' => 'Admin Toko',
                'password' => Hash::make('password123'),
            ]
        );
        $admin->assignRole('Admin Toko');

        // 5. Create Dummy Kasir
        $kasir = User::updateOrCreate(
            ['email' => 'kasir@nusaindah.com'],
            [
                'store_id' => $store->id,
                'name' => 'Kasir Utama',
                'password' => Hash::make('password123'),
            ]
        );
        $kasir->assignRole('Kasir');

        // 6. Seed Katalog Menu F&B Demo (Kategori Berikon + Foto Menu + Stok Awal)
        $this->call(FnbDemoSeeder::class);
    }
}
