<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class CoreRbacSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function () {

            // 1) Roles
            $roles = [
                ['name' => 'super_admin', 'label' => 'Super Admin', 'is_system' => 1],
                ['name' => 'admin',       'label' => 'Admin',       'is_system' => 1],
                ['name' => 'atasan',      'label' => 'Atasan',      'is_system' => 1],
                ['name' => 'staff',       'label' => 'Staff',       'is_system' => 1],
            ];

            foreach ($roles as $r) {
                DB::table('roles')->updateOrInsert(
                    ['name' => $r['name']],
                    $r
                );
            }

            // 2) Permissions (Core)
            $perms = [
                // dashboard
                ['code'=>'core.dashboard.view','module'=>'core','label'=>'View Dashboard','description'=>null],

                // users
                ['code'=>'core.users.view','module'=>'core','label'=>'View Users','description'=>null],
                ['code'=>'core.users.create','module'=>'core','label'=>'Create User','description'=>null],
                ['code'=>'core.users.update','module'=>'core','label'=>'Update User','description'=>null],
                ['code'=>'core.users.toggle','module'=>'core','label'=>'Toggle User Active','description'=>null],
                ['code'=>'core.users.sync_roles','module'=>'core','label'=>'Sync User Roles','description'=>null],

                // roles
                ['code'=>'core.roles.view','module'=>'core','label'=>'View Roles','description'=>null],
                ['code'=>'core.roles.create','module'=>'core','label'=>'Create Role','description'=>null],
                ['code'=>'core.roles.update','module'=>'core','label'=>'Update Role','description'=>null],
                ['code'=>'core.roles.delete','module'=>'core','label'=>'Delete Role','description'=>null],
                ['code'=>'core.roles.sync_permissions','module'=>'core','label'=>'Sync Role Permissions','description'=>null],

                // menus
                ['code'=>'core.menus.view','module'=>'core','label'=>'View Menus','description'=>null],
                ['code'=>'core.menus.create','module'=>'core','label'=>'Create Menu','description'=>null],
                ['code'=>'core.menus.update','module'=>'core','label'=>'Update Menu','description'=>null],
                ['code'=>'core.menus.delete','module'=>'core','label'=>'Delete Menu','description'=>null],
                ['code'=>'core.menus.toggle','module'=>'core','label'=>'Toggle Menu Active','description'=>null],

                // audit
                ['code'=>'core.audit.view','module'=>'core','label'=>'View Audit Logs','description'=>null],
            ];

            foreach ($perms as $p) {
                DB::table('permissions')->updateOrInsert(
                    ['code' => $p['code']],
                    $p
                );
            }

            // helper: id lookup
            $roleId = fn(string $name) => DB::table('roles')->where('name', $name)->value('id');
            $permId = fn(string $code) => DB::table('permissions')->where('code', $code)->value('id');

            // 3) Role -> Permissions mapping
            $map = [
                'admin' => [
                    'core.dashboard.view',
                    'core.users.view','core.users.create','core.users.update','core.users.toggle','core.users.sync_roles',
                    'core.roles.view',
                    'core.menus.view',
                    'core.audit.view',
                ],
                'atasan' => [
                    'core.dashboard.view',
                ],
                'staff' => [
                    'core.dashboard.view',
                ],
            ];

            // optional: dokumentasi super_admin (boleh aktifkan)
            // $map['super_admin'] = array_column($perms, 'code');

            foreach ($map as $roleName => $permCodes) {
                $rid = $roleId($roleName);
                if (!$rid) continue;

                DB::table('role_permissions')->where('role_id', $rid)->delete();

                foreach ($permCodes as $code) {
                    $pid = $permId($code);
                    if (!$pid) continue;

                    DB::table('role_permissions')->insert([
                        'role_id' => $rid,
                        'permission_id' => $pid,
                    ]);
                }
            }
        });
    }
}
