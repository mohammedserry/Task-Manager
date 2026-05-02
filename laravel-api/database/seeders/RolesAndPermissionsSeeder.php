<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class RolesAndPermissionsSeeder extends Seeder
{
    public function run(): void
    {
        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();

        $permissions = [
            'manage-tenants',
            'manage-users',
            'manage-workspaces',
            'manage-projects',
            'manage-tasks',
            'view-tasks',
            'comment-tasks',
        ];

        foreach ($permissions as $permission) {
            Permission::firstOrCreate(['name' => $permission]);
        }

        Role::firstOrCreate(['name' => 'super-admin'])->givePermissionTo(Permission::all());
        Role::firstOrCreate(['name' => 'admin'])->givePermissionTo([
            'manage-users', 'manage-workspaces', 'manage-projects', 'manage-tasks', 'view-tasks', 'comment-tasks',
        ]);
        Role::firstOrCreate(['name' => 'member'])->givePermissionTo([
            'manage-tasks', 'view-tasks', 'comment-tasks',
        ]);
        Role::firstOrCreate(['name' => 'viewer'])->givePermissionTo([
            'view-tasks',
        ]);
    }
}
