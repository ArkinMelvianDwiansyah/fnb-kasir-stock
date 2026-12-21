<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;
use Illuminate\Support\Facades\Hash;
use App\Models\User;

class RolesAndPermissionsSeeder extends Seeder
{
    public function run(): void
    {
        // Reset cached roles and permissions
        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();

        // 1. Create Permissions (Berdasarkan SECURITY.md)
        $permissions = [
            'view_dashboard',
            'manage_users',
            'manage_roles',
            'manage_stores',
            'manage_products',
            'manage_stock',
            'perform_checkout',
            'perform_opname',
            'void_transaction',
            'view_reports',
            'manage_settings'
        ];

        foreach ($permissions as $permission) {
            Permission::findOrCreate($permission);
        }

        // 2. Create Roles & Assign Permissions
        
        // Kasir
        $kasir = Role::findOrCreate('Kasir');
        $kasir->givePermissionTo(['perform_checkout', 'view_dashboard']);

        // Admin Toko
        $adminToko = Role::findOrCreate('Admin Toko');
        $adminToko->givePermissionTo([
            'view_dashboard', 'manage_products', 'manage_stock', 
            'perform_opname', 'perform_checkout', 'void_transaction'
        ]);

        // Owner (Super Admin)
        $owner = Role::findOrCreate('Owner');
        $owner->givePermissionTo(Permission::all());

        // 3. Create Users
        $owner = User::firstOrCreate(
            ['email' => 'owner@nusaindah.com'],
            [
                'name' => 'Owner NUSAINDAH',
                'password' => Hash::make('password')
            ]
        );
        $owner->assignRole('Owner');

        $admin = User::firstOrCreate(
            ['email' => 'admin@nusaindah.com'],
            [
                'name' => 'Admin Toko NUSAINDAH',
                'password' => Hash::make('password')
            ]
        );
        $admin->assignRole('Admin Toko');

        $kasir = User::firstOrCreate(
            ['email' => 'kasir@nusaindah.com'],
            [
                'name' => 'Kasir Utama NUSAINDAH',
                'password' => Hash::make('password')
            ]
        );
        $kasir->assignRole('Kasir');
    }
}
