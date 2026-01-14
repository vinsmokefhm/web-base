<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

class MenuService
{
    public function isSuperAdmin(int $userId): bool
    {
        return DB::table('user_roles')
            ->join('roles', 'roles.id', '=', 'user_roles.role_id')
            ->where('user_roles.user_id', $userId)
            ->where('roles.name', 'super_admin')
            ->exists();
    }

    public function getMenuTreeForUser(int $userId, ?array $allowedPermissionCodes = null): array
    {
        $menus = DB::table('menus')
            ->where('is_active', true)
            ->orderByRaw('COALESCE(parent_id, 0) ASC')
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get(['id','title','icon','path','parent_id','sort_order','permission_code','module']);

        $filtered = $menus->filter(function ($m) use ($allowedPermissionCodes) {
            if ($allowedPermissionCodes === null) return true;
            if (!$m->permission_code) return true;
            return in_array($m->permission_code, $allowedPermissionCodes, true);
        })->values();

        $items = [];
        foreach ($filtered as $m) {
            $items[$m->id] = [
                'id' => $m->id,
                'title' => $m->title,
                'icon' => $m->icon,
                'path' => $m->path,
                'parent_id' => $m->parent_id,
                'sort_order' => (int) $m->sort_order,
                'permission_code' => $m->permission_code,
                'module' => $m->module,
                'children' => [],
            ];
        }

        $tree = [];
        foreach ($items as $id => &$node) {
            if ($node['parent_id'] && isset($items[$node['parent_id']])) {
                $items[$node['parent_id']]['children'][] = &$node;
            } else {
                $tree[] = &$node;
            }
        }

        $sortFn = function (&$nodes) use (&$sortFn) {
            usort($nodes, fn($a, $b) => $a['sort_order'] <=> $b['sort_order']);
            foreach ($nodes as &$n) {
                if (!empty($n['children'])) $sortFn($n['children']);
            }
        };
        $sortFn($tree);

        return $tree;
    }
}
