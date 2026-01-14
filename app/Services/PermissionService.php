<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class PermissionService
{
    /**
     * Ambil permission efektif user:
     * - dari role_permissions (via user_roles)
     * - ditimpa user_permissions: deny menghapus, allow menambah
     */
    public function getEffectivePermissions(int $userId): array
    {
        return Cache::remember($this->cacheKey($userId), now()->addMinutes(30), function () use ($userId) {

            // 1) Permissions dari roles
            $rolePerms = DB::table('role_permissions')
                ->join('user_roles', 'user_roles.role_id', '=', 'role_permissions.role_id')
                ->join('permissions', 'permissions.id', '=', 'role_permissions.permission_id')
                ->where('user_roles.user_id', $userId)
                ->pluck('permissions.code')
                ->unique()
                ->values()
                ->all();

            // 2) Overrides per user
            $overrides = DB::table('user_permissions')
                ->join('permissions', 'permissions.id', '=', 'user_permissions.permission_id')
                ->where('user_permissions.user_id', $userId)
                ->get(['permissions.code as code', 'user_permissions.effect as effect']);

            $allow = [];
            $deny  = [];

            foreach ($overrides as $row) {
                if ($row->effect === 'deny') {
                    $deny[] = $row->code;
                } else {
                    $allow[] = $row->code;
                }
            }

            // 3) Effective = (rolePerms - deny) U allow
            $effective = array_values(array_unique(array_merge(
                array_diff($rolePerms, $deny),
                $allow
            )));

            return $effective;
        });
    }

    public function hasPermission(int $userId, string $permissionCode): bool
    {
        $perms = $this->getEffectivePermissions($userId);
        return in_array($permissionCode, $perms, true);
    }

    public function forgetCache(int $userId): void
    {
        Cache::forget($this->cacheKey($userId));
    }

    private function cacheKey(int $userId): string
    {
        return "user:{$userId}:permissions:v1";
    }
}
