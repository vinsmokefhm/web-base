<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class MenuController extends Controller
{
    /**
     * GET /api/menus
     * Return tree menu (untuk admin builder / UI)
     */
    public function index()
    {
        $menus = DB::table('menus')
            ->orderByRaw('COALESCE(parent_id, 0) ASC')
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get([
                'id', 'title', 'icon', 'path', 'parent_id',
                'sort_order', 'is_active', 'permission_code', 'module',
                'created_at', 'updated_at'
            ]);

        return response()->json([
            'data' => $this->buildTree($menus),
        ]);
    }

    /**
     * GET /api/menus/flat
     * Return flat list (berguna untuk dropdown parent)
     */
    public function flat()
    {
        $menus = DB::table('menus')
            ->orderByRaw('COALESCE(parent_id, 0) ASC')
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get([
                'id', 'title', 'parent_id', 'sort_order', 'is_active'
            ]);

        return response()->json(['data' => $menus]);
    }

    /**
     * POST /api/menus
     * Create menu item
     */
    public function store(Request $request)
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:100'],
            'icon' => ['nullable', 'string', 'max:100'],
            'path' => ['nullable', 'string', 'max:255'],
            'parent_id' => ['nullable', 'integer', 'exists:menus,id'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
            'is_active' => ['nullable', 'boolean'],
            'permission_code' => ['nullable', 'string', 'max:150'],
            'module' => ['nullable', 'string', 'max:100'],
        ]);

        // validasi: parent tidak boleh mengarah ke dirinya (create belum ada id, aman)
        // validasi optional: permission_code harus exist di permissions.code (kalau kamu mau strict)
        if (!empty($data['permission_code'])) {
            $exists = DB::table('permissions')->where('code', $data['permission_code'])->exists();
            if (!$exists) {
                return response()->json([
                    'message' => 'permission_code tidak ditemukan di tabel permissions',
                ], 422);
            }
        }

        $id = DB::table('menus')->insertGetId([
            'title' => $data['title'],
            'icon' => $data['icon'] ?? null,
            'path' => $data['path'] ?? null,
            'parent_id' => $data['parent_id'] ?? null,
            'sort_order' => $data['sort_order'] ?? 0,
            'is_active' => $data['is_active'] ?? true,
            'permission_code' => $data['permission_code'] ?? null,
            'module' => $data['module'] ?? null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return response()->json([
            'message' => 'Menu created',
            'id' => $id,
        ], 201);
    }

    /**
     * PUT /api/menus/{id}
     * Update menu item
     */
    public function update(Request $request, int $id)
    {
        $menu = DB::table('menus')->where('id', $id)->first();
        if (!$menu) {
            return response()->json(['message' => 'Menu not found'], 404);
        }

        $data = $request->validate([
            'title' => ['sometimes', 'string', 'max:100'],
            'icon' => ['nullable', 'string', 'max:100'],
            'path' => ['nullable', 'string', 'max:255'],
            'parent_id' => ['nullable', 'integer', 'exists:menus,id'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
            'is_active' => ['nullable', 'boolean'],
            'permission_code' => ['nullable', 'string', 'max:150'],
            'module' => ['nullable', 'string', 'max:100'],
        ]);

        // parent_id tidak boleh dirinya sendiri
        if (array_key_exists('parent_id', $data) && $data['parent_id'] === $id) {
            return response()->json(['message' => 'parent_id tidak boleh sama dengan id menu'], 422);
        }

        // optional strict check permission_code
        if (array_key_exists('permission_code', $data) && !empty($data['permission_code'])) {
            $exists = DB::table('permissions')->where('code', $data['permission_code'])->exists();
            if (!$exists) {
                return response()->json([
                    'message' => 'permission_code tidak ditemukan di tabel permissions',
                ], 422);
            }
        }

        // cegah loop: jangan boleh set parent menjadi anaknya sendiri (cycle)
        if (array_key_exists('parent_id', $data) && $data['parent_id']) {
            if ($this->wouldCreateCycle($id, (int)$data['parent_id'])) {
                return response()->json([
                    'message' => 'Tidak boleh membuat parent-child cycle pada menu',
                ], 422);
            }
        }

        DB::table('menus')->where('id', $id)->update(array_merge(
            $data,
            ['updated_at' => now()]
        ));

        return response()->json(['message' => 'Menu updated']);
    }

    /**
     * DELETE /api/menus/{id}
     * Delete menu item (akan hapus anak-anak juga)
     * (Kalau kamu mau aman: ubah jadi disable)
     */
    public function destroy(int $id)
    {
        $menu = DB::table('menus')->where('id', $id)->first();
        if (!$menu) {
            return response()->json(['message' => 'Menu not found'], 404);
        }

        DB::transaction(function () use ($id) {
            // delete children dulu
            DB::table('menus')->where('parent_id', $id)->delete();
            DB::table('menus')->where('id', $id)->delete();
        });

        return response()->json(['message' => 'Menu deleted']);
    }

    /**
     * PUT /api/menus/{id}/toggle
     * Toggle active
     */
    public function toggle(int $id)
    {
        $menu = DB::table('menus')->where('id', $id)->first();
        if (!$menu) {
            return response()->json(['message' => 'Menu not found'], 404);
        }

        $new = !$menu->is_active;

        DB::table('menus')->where('id', $id)->update([
            'is_active' => $new,
            'updated_at' => now(),
        ]);

        return response()->json([
            'message' => 'Menu toggled',
            'is_active' => (bool)$new,
        ]);
    }

    // ==========================
    // Helpers
    // ==========================
    private function buildTree($menus): array
    {
        $items = [];
        foreach ($menus as $m) {
            $items[$m->id] = [
                'id' => $m->id,
                'title' => $m->title,
                'icon' => $m->icon,
                'path' => $m->path,
                'parent_id' => $m->parent_id,
                'sort_order' => (int) $m->sort_order,
                'is_active' => (bool) $m->is_active,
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

        // sort children by sort_order
        $sortFn = function (&$nodes) use (&$sortFn) {
            usort($nodes, fn($a, $b) => $a['sort_order'] <=> $b['sort_order']);
            foreach ($nodes as &$n) {
                if (!empty($n['children'])) $sortFn($n['children']);
            }
        };
        $sortFn($tree);

        return $tree;
    }

    private function wouldCreateCycle(int $menuId, int $newParentId): bool
    {
        // naik ke atas dari newParentId, kalau ketemu menuId berarti cycle
        $current = $newParentId;
        $guard = 0;

        while ($current !== 0 && $guard < 100) {
            if ($current === $menuId) return true;

            $parent = DB::table('menus')->where('id', $current)->value('parent_id');
            if (!$parent) break;

            $current = (int) $parent;
            $guard++;
        }

        return false;
    }
}
