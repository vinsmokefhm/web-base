<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use RuntimeException;

class SuperAdminProtectionService
{
    private const SUPER_ADMIN_ROLE_NAME = 'super_admin';

    public function superAdminRoleId(): int
    {
        $id = DB::table('roles')->where('name', self::SUPER_ADMIN_ROLE_NAME)->value('id');
        if (!$id) throw new RuntimeException("Role super_admin tidak ditemukan (roles.name='super_admin').");
        return (int) $id;
    }

    public function isUserSuperAdmin(int $userId): bool
    {
        $rid = $this->superAdminRoleId();
        return DB::table('user_roles')->where('user_id', $userId)->where('role_id', $rid)->exists();
    }

    /** jumlah super_admin yang AKTIF (users.is_active=1) */
    public function activeSuperAdminCountForUpdate(): int
    {
        $rid = $this->superAdminRoleId();

        return (int) DB::table('user_roles as ur')
            ->join('users as u', 'u.id', '=', 'ur.user_id')
            ->where('ur.role_id', $rid)
            ->where('u.is_active', 1)
            ->distinct('ur.user_id')
            ->lockForUpdate()
            ->count('ur.user_id');
    }

    /** guard sebelum deactivate */
    public function assertNotDeactivatingLastSuperAdmin(int $targetUserId, bool $newIsActive): void
    {
        DB::transaction(function () use ($targetUserId, $newIsActive) {
            $u = DB::table('users')->where('id', $targetUserId)->lockForUpdate()->first();
            if (!$u) throw new RuntimeException('User tidak ditemukan.');

            $isDeactivating = ((int)$u->is_active === 1) && ($newIsActive === false);
            if (!$isDeactivating) return;

            if ($this->isUserSuperAdmin($targetUserId)) {
                if ($this->activeSuperAdminCountForUpdate() <= 1) {
                    throw new RuntimeException('Tidak boleh menonaktifkan super_admin terakhir.');
                }
            }
        });
    }

    /** guard sebelum sync roles (final state = $newRoleIds) */
    public function assertNotRemovingLastSuperAdmin(int $targetUserId, array $newRoleIds): void
    {
        DB::transaction(function () use ($targetUserId, $newRoleIds) {
            $u = DB::table('users')->where('id', $targetUserId)->lockForUpdate()->first();
            if (!$u) throw new RuntimeException('User tidak ditemukan.');

            $rid = $this->superAdminRoleId();

            $wasSuperAdmin = DB::table('user_roles')
                ->where('user_id', $targetUserId)
                ->where('role_id', $rid)
                ->lockForUpdate()
                ->exists();

            $willBeSuperAdmin = in_array($rid, array_map('intval', $newRoleIds), true);

            if ($wasSuperAdmin && !$willBeSuperAdmin && (int)$u->is_active === 1) {
                if ($this->activeSuperAdminCountForUpdate() <= 1) {
                    throw new RuntimeException('Tidak boleh melepas super_admin terakhir dari sistem.');
                }
            }
        });
    }
}
