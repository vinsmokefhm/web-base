<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class PermissionSeeder extends Seeder
{
    public function run(): void
    {
        $permissions = [
            // CORE
            ['code' => 'core.dashboard.view', 'module' => 'core', 'label' => 'View Dashboard'],

            ['code' => 'core.users.view',   'module' => 'core', 'label' => 'View Users'],
            ['code' => 'core.users.create', 'module' => 'core', 'label' => 'Create Users'],
            ['code' => 'core.users.update', 'module' => 'core', 'label' => 'Update Users'],
            ['code' => 'core.users.delete', 'module' => 'core', 'label' => 'Delete Users'],

            ['code' => 'core.roles.view',   'module' => 'core', 'label' => 'View Roles'],
            ['code' => 'core.roles.create', 'module' => 'core', 'label' => 'Create Roles'],
            ['code' => 'core.roles.update', 'module' => 'core', 'label' => 'Update Roles'],
            ['code' => 'core.roles.delete', 'module' => 'core', 'label' => 'Delete Roles'],

            ['code' => 'core.permissions.view', 'module' => 'core', 'label' => 'View Permissions'],
            ['code' => 'core.menus.view',       'module' => 'core', 'label' => 'View Menus'],
            ['code' => 'core.audit.view',       'module' => 'core', 'label' => 'View Audit Logs'],
        ];

        foreach ($permissions as $p) {
            DB::table('permissions')->updateOrInsert(
                ['code' => $p['code']],
                array_merge($p, [
                    'created_at' => now(),
                    'updated_at' => now(),
                ])
            );
        }
    }
}
