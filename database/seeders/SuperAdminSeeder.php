<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class SuperAdminSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function () {

            // 1) Pastikan role super_admin ada
            DB::table('roles')->updateOrInsert(
                ['name' => 'super_admin'],
                [
                    'label' => 'Super Admin',
                    'is_system' => true,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]
            );

            $roleId = DB::table('roles')->where('name', 'super_admin')->value('id');

            // 2) Buat user super admin (pakai NIK)
            $employeeId = 'SA001';        // ganti sesuai kebutuhan perusahaan
            $password   = 'system';       // sementara (nanti bisa diubah kebijakan)

            $userId = DB::table('users')->where('employee_id', $employeeId)->value('id');

            if (!$userId) {
                $userId = DB::table('users')->insertGetId([
                    'name' => 'Super Admin',
                    'employee_id' => $employeeId,
                    'email' => null,
                    'password' => Hash::make($password),
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            // 3) Assign role ke user
            DB::table('user_roles')->updateOrInsert(
                ['user_id' => $userId, 'role_id' => $roleId],
                ['created_at' => now(), 'updated_at' => now()]
            );
        });
    }
}
