<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\PermissionService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class MeController extends Controller
{
    public function me(Request $request)
    {
        $user = $request->user();

        return response()->json([
            'id' => $user->id,
            'employee_id' => $user->employee_id,
            'name' => $user->name,
        ]);
    }

    public function permissions(Request $request, PermissionService $permissionService)
    {
        $user = $request->user();

        // super_admin -> boleh dianggap punya semua permission (opsional)
        // tapi lebih aman: tetap return hasil effective permissions
        $perms = $permissionService->getEffectivePermissions($user->id);

        return response()->json([
            'permissions' => $perms,
        ]);
    }

    public function menus(Request $request, PermissionService $permissionService)
    {
        $user = $request->user();

        // bypass super_admin: ambil semua menu aktif
        $isSuperAdmin = DB::table('user_roles')
            ->join('roles', 'roles.id', '=', 'user_roles.role_id')
            ->where('user_roles.user_id', $user->id)
            ->where('roles.name', 'super_admin')
            ->exists();

        $allowed = $isSuperAdmin
            ? null
            : array_flip($permissionService->getEffectivePermissions($user->id)); // set cepat

        $menus = DB::table('menus')
            ->where('is_active', true)
            ->orderBy('parent_id')
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get([
                'id', 'title', 'icon', 'path', 'parent_id', 'sort_order', 'permission_code', 'module'
            ]);

        // filter menu sesuai permission
        $filtered = $menus->filter(function ($m) use ($allowed, $isSuperAdmin) {
            if ($isSuperAdmin) return true;
            if (!$m->permission_code) return true;
            return isset($allowed[$m->permission_code]);
        })->values();

        // build tree
        $byParent = [];
        foreach ($filtered as $m) {
            $parentId = $m->parent_id ?? 0;
            $byParent[$parentId][] = [
                'id' => $m->id,
                'title' => $m->title,
                'icon' => $m->icon,
                'path' => $m->path,
                'permission_code' => $m->permission_code,
                'module' => $m->module,
                'children' => [],
            ];
        }

        $build = function ($parentId) use (&$build, &$byParent) {
            $nodes = $byParent[$parentId] ?? [];
            foreach ($nodes as &$n) {
                $n['children'] = $build($n['id']);
            }
            return $nodes;
        };

        $tree = $build(0);

        return response()->json([
            'menus' => $tree,
        ]);
    }
}
