<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class CoreSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function () {

            /**
             * 1) Roles (bawaan)
             */
            $roles = [
                ['name' => 'super_admin', 'label' => 'Super Admin', 'is_system' => true],
                ['name' => 'admin',       'label' => 'Admin',       'is_system' => true],
                ['name' => 'atasan',      'label' => 'Atasan',      'is_system' => true],
                ['name' => 'staff',       'label' => 'Staff',       'is_system' => true],
            ];

            foreach ($roles as $r) {
                DB::table('roles')->updateOrInsert(
                    ['name' => $r['name']],
                    array_merge($r, [
                        'created_at' => now(),
                        'updated_at' => now(),
                    ])
                );
            }

            $roleIdSuperAdmin = DB::table('roles')->where('name', 'super_admin')->value('id');
            $roleIdAdmin      = DB::table('roles')->where('name', 'admin')->value('id');
            $roleIdAtasan     = DB::table('roles')->where('name', 'atasan')->value('id');
            $roleIdStaff      = DB::table('roles')->where('name', 'staff')->value('id');

            /**
             * 2) Permissions awal (core)
             * Kamu bisa nambah nanti tanpa ubah struktur.
             */
            $permissions = [
                // CORE
                ['code' => 'core.dashboard.view', 'module' => 'core', 'label' => 'View Dashboard'],

                ['code' => 'core.users.view',     'module' => 'core', 'label' => 'View Users'],
                ['code' => 'core.users.create',   'module' => 'core', 'label' => 'Create Users'],
                ['code' => 'core.users.update',   'module' => 'core', 'label' => 'Update Users'],
                ['code' => 'core.users.delete',   'module' => 'core', 'label' => 'Delete Users'],

                ['code' => 'core.roles.view',     'module' => 'core', 'label' => 'View Roles'],
                ['code' => 'core.roles.create',   'module' => 'core', 'label' => 'Create Roles'],
                ['code' => 'core.roles.update',   'module' => 'core', 'label' => 'Update Roles'],
                ['code' => 'core.roles.delete',   'module' => 'core', 'label' => 'Delete Roles'],

                ['code' => 'core.permissions.view',   'module' => 'core', 'label' => 'View Permissions'],
                ['code' => 'core.permissions.create', 'module' => 'core', 'label' => 'Create Permissions'],
                ['code' => 'core.permissions.update', 'module' => 'core', 'label' => 'Update Permissions'],
                ['code' => 'core.permissions.delete', 'module' => 'core', 'label' => 'Delete Permissions'],

                ['code' => 'core.menus.view',     'module' => 'core', 'label' => 'View Menus'],
                ['code' => 'core.menus.create',   'module' => 'core', 'label' => 'Create Menus'],
                ['code' => 'core.menus.update',   'module' => 'core', 'label' => 'Update Menus'],
                ['code' => 'core.menus.delete',   'module' => 'core', 'label' => 'Delete Menus'],

                ['code' => 'core.audit.view',     'module' => 'core', 'label' => 'View Audit Logs'],
            ];

            foreach ($permissions as $p) {
                DB::table('permissions')->updateOrInsert(
                    ['code' => $p['code']],
                    array_merge($p, [
                        'description' => $p['description'] ?? null,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ])
                );
            }

            // Helper: ambil permission_id by code
            $permId = fn(string $code) => DB::table('permissions')->where('code', $code)->value('id');

            /**
             * 3) Assign permissions ke role
             * - super_admin: semua permission
             * - admin: core dashboard + manage users/menus (contoh)
             * - atasan: dashboard + audit view (contoh)
             * - staff: dashboard view aja (contoh)
             */

            // super_admin => ALL
            $allPermIds = DB::table('permissions')->pluck('id')->all();
            foreach ($allPermIds as $pid) {
                DB::table('role_permissions')->updateOrInsert(
                    ['role_id' => $roleIdSuperAdmin, 'permission_id' => $pid],
                    ['created_at' => now(), 'updated_at' => now()]
                );
            }

            // admin => contoh set (silakan kamu ubah sesuai kebutuhan)
            $adminPermCodes = [
                'core.dashboard.view',

                'core.users.view',
                'core.users.create',
                'core.users.update',

                'core.menus.view',
                'core.menus.create',
                'core.menus.update',
            ];
            foreach ($adminPermCodes as $code) {
                DB::table('role_permissions')->updateOrInsert(
                    ['role_id' => $roleIdAdmin, 'permission_id' => $permId($code)],
                    ['created_at' => now(), 'updated_at' => now()]
                );
            }

            // atasan => contoh set
            $atasanPermCodes = [
                'core.dashboard.view',
                'core.audit.view',
            ];
            foreach ($atasanPermCodes as $code) {
                DB::table('role_permissions')->updateOrInsert(
                    ['role_id' => $roleIdAtasan, 'permission_id' => $permId($code)],
                    ['created_at' => now(), 'updated_at' => now()]
                );
            }

            // staff => contoh set
            $staffPermCodes = [
                'core.dashboard.view',
            ];
            foreach ($staffPermCodes as $code) {
                DB::table('role_permissions')->updateOrInsert(
                    ['role_id' => $roleIdStaff, 'permission_id' => $permId($code)],
                    ['created_at' => now(), 'updated_at' => now()]
                );
            }

            /**
             * 4) Buat user Super Admin (akun awal)
             * Ubah email/password sesuai kebutuhanmu.
             */
            $superEmail = 'superadmin@test';
            $superPassword = 'admin123';


            $superUserId = DB::table('users')
                ->where('employee_id', $superEmployeeId)
                ->value('id');

            if (!$superUserId) {
                $superUserId = DB::table('users')->insertGetId([
                    'name' => 'Super Admin',
                    'employee_id' => $superEmployeeId,
                    'email' => null, // optional
                    'password' => Hash::make($superPassword),
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            // Assign role super_admin ke user
            DB::table('user_roles')->updateOrInsert(
                ['user_id' => $superUserId, 'role_id' => $roleIdSuperAdmin],
                ['created_at' => now(), 'updated_at' => now()]
            );

            /**
             * 5) Seed Menu (sidebar)
             * Struktur:
             * - Dashboard
             * - Core (parent)
             *   - Users
             *   - Roles
             *   - Permissions
             *   - Menus
             *   - Audit Logs
             */

            // Dashboard (top-level)
            $dashboardMenuId = DB::table('menus')->insertGetId([
                'title' => 'Dashboard',
                'icon' => 'home',
                'path' => '/dashboard',
                'parent_id' => null,
                'sort_order' => 1,
                'is_active' => true,
                'permission_code' => 'core.dashboard.view',
                'module' => 'core',
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            // Core (parent group)
            $coreParentId = DB::table('menus')->insertGetId([
                'title' => 'Core',
                'icon' => 'settings',
                'path' => null,
                'parent_id' => null,
                'sort_order' => 10,
                'is_active' => true,
                'permission_code' => null, // parent boleh tanpa permission
                'module' => 'core',
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $coreChildren = [
                [
                    'title' => 'Users',
                    'icon' => 'users',
                    'path' => '/core/users',
                    'permission_code' => 'core.users.view',
                    'sort_order' => 1,
                ],
                [
                    'title' => 'Roles',
                    'icon' => 'shield',
                    'path' => '/core/roles',
                    'permission_code' => 'core.roles.view',
                    'sort_order' => 2,
                ],
                [
                    'title' => 'Permissions',
                    'icon' => 'key',
                    'path' => '/core/permissions',
                    'permission_code' => 'core.permissions.view',
                    'sort_order' => 3,
                ],
                [
                    'title' => 'Menus',
                    'icon' => 'menu',
                    'path' => '/core/menus',
                    'permission_code' => 'core.menus.view',
                    'sort_order' => 4,
                ],
                [
                    'title' => 'Audit Logs',
                    'icon' => 'activity',
                    'path' => '/core/audit',
                    'permission_code' => 'core.audit.view',
                    'sort_order' => 5,
                ],
            ];

            foreach ($coreChildren as $c) {
                DB::table('menus')->insert([
                    'title' => $c['title'],
                    'icon' => $c['icon'],
                    'path' => $c['path'],
                    'parent_id' => $coreParentId,
                    'sort_order' => $c['sort_order'],
                    'is_active' => true,
                    'permission_code' => $c['permission_code'],
                    'module' => 'core',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            /**
             * 6) (Opsional) Audit log entry awal
             */
            DB::table('audit_logs')->insert([
                'actor_user_id' => $superUserId,
                'action' => 'seeded',
                'auditable_type' => null,
                'auditable_id' => null,
                'old_values' => null,
                'new_values' => json_encode([
                    'roles' => count($roles),
                    'permissions' => count($permissions),
                    'menus' => 1 + 1 + count($coreChildren), // dashboard + core parent + children
                ]),
                'ip' => null,
                'user_agent' => 'seeder',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        });
    }
}
