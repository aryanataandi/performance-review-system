<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RolePermissionSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $permissions = [
            'view dashboard',
            'manage users',
            'manage roles',
            'manage departments',
            'manage positions',
            'manage review periods',
            'manage competencies',
            'manage questions',
            'manage review assignments',
            'manage review relation weights',
            'manage cendol bata limits',
            'manage bata reports',
            'manage performance reviews',
            'manage settings',
        ];

        foreach ($permissions as $permission) {
            Permission::findOrCreate($permission, 'web');
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $admin = Role::findOrCreate('admin', 'web');
        $manager = Role::findOrCreate('manager', 'web');
        $employee = Role::findOrCreate('employee', 'web');

        $admin->syncPermissions($permissions);
        $manager->syncPermissions([
            'view dashboard',
            'manage performance reviews',
        ]);
        $employee->syncPermissions([
            'view dashboard',
        ]);
    }
}
