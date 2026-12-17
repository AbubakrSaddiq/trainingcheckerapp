<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RolesAndPermissionsSeeder extends Seeder
{
    private const ROLES = [
        'System Administrator' => ['users.manage', 'settings.manage', 'reference-data.manage', 'audit.view', 'staff.view'],
        'Initiator' => ['staff.view', 'staff.create', 'staff.update', 'staff.import', 'training.prepare', 'training.submit'],
        'HR Reviewer' => ['staff.view', 'training.review', 'training.approve'],
    ];

    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach (self::ROLES as $roleName => $permissions) {
            foreach ($permissions as $permission) {
                Permission::findOrCreate($permission, 'web');
            }

            Role::findOrCreate($roleName, 'web')->syncPermissions($permissions);
        }
    }
}
