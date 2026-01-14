<?php

namespace App\Http\Controllers\Web\Core;

use App\Http\Controllers\Controller;
use App\Services\AuditService;
use App\Services\MenuService;
use App\Services\PermissionService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class MenuPageController extends Controller
{
    public function index(Request $request, MenuService $menuService, PermissionService $permissionService)
    {
        $user = $request->user();
        $menus = $this->menusFor($user->id, $menuService, $permissionService);

        // Builder harus lihat semua menu (bukan yg ter-filter permission user)
        $allMenusFlat = DB::table('menus')
            ->orderByRaw('COALESCE(parent_id, 0) ASC')
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get(['id','title','parent_id','sort_order','is_active']);

        $allMenusTree = $this->buildTree($allMenusFlat);

        return view('pages.core.menus.index', [
            'title' => 'Core - Menus',
            'menus' => $menus,        // sidebar (sesuai permission user)
            'tree' => $allMenusTree,  // builder list (semua menu)
        ]);
    }

    public function create(Request $request, MenuService $menuService, PermissionService $permissionService)
    {
        $user = $request->user();
        $menus = $this->menusFor($user->id, $menuService, $permissionService);

        $parents = DB::table('menus')
            ->whereNull('parent_id')
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get(['id','title']);

        $permissions = DB::table('permissions')
            ->orderBy('module')
            ->orderBy('code')
            ->get(['code','module','label']);

        return view('pages.core.menus.create', [
            'title' => 'Tambah Menu',
            'menus' => $menus,
            'parents' => $parents,
            'permissions' => $permissions,
        ]);
    }

    public function store(Request $request, AuditService $auditService)
    {
        $data = $request->validate([
            'title' => ['required','string','max:100'],
            'path' => ['nullable','string','max:255'],
            'icon' => ['nullable','string','max:100'],
            'module' => ['nullable','string','max:100'],
            'parent_id' => ['nullable','integer','exists:menus,id'],
            'sort_order' => ['nullable','integer','min:0'],
            'is_active' => ['nullable','boolean'],
            'permission_code' => ['nullable','string','max:150'],
        ]);

        if (!empty($data['permission_code'])) {
            $exists = DB::table('permissions')->where('code', $data['permission_code'])->exists();
            if (!$exists) {
                return back()->withErrors(['permission_code' => 'permission_code tidak ditemukan'])->withInput();
            }
        }

        $menuId = DB::table('menus')->insertGetId([
            'title' => $data['title'],
            'path' => $data['path'] ?? null,
            'icon' => $data['icon'] ?? null,
            'module' => $data['module'] ?? null,
            'parent_id' => $data['parent_id'] ?? null,
            'sort_order' => $data['sort_order'] ?? 0,
            'is_active' => $data['is_active'] ?? true,
            'permission_code' => $data['permission_code'] ?? null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $parentTitle = null;
        if (!empty($data['parent_id'])) {
            $parentTitle = DB::table('menus')->where('id', $data['parent_id'])->value('title');
        }

        // ✅ AUDIT LOG: create menu
        $auditService->log(
            $request->user()->id,
            'create',
            'core.menus',
            'Menu',
            $menuId,
            'Create menu',
            [
                'title' => $data['title'],
                'path' => $data['path'] ?? null,
                'icon' => $data['icon'] ?? null,
                'module' => $data['module'] ?? null,
                'parent_id' => $data['parent_id'] ?? null,
                'parent_title' => $parentTitle,
                'sort_order' => $data['sort_order'] ?? 0,
                'permission_code' => $data['permission_code'] ?? null,
                'is_active' => $data['is_active'] ?? true,
            ],
            $request->ip(),
            $request->userAgent()
        );

        return redirect()->route('core.menus.index')->with('success', 'Menu berhasil dibuat');
    }

    public function edit(Request $request, MenuService $menuService, PermissionService $permissionService, int $id)
    {
        $menu = DB::table('menus')->where('id', $id)->first();
        if (!$menu) return redirect()->route('core.menus.index')->with('error', 'Menu tidak ditemukan');

        $user = $request->user();
        $menus = $this->menusFor($user->id, $menuService, $permissionService);

        $parents = DB::table('menus')
            ->whereNull('parent_id')
            ->where('id', '!=', $id)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get(['id','title']);

        $permissions = DB::table('permissions')
            ->orderBy('module')
            ->orderBy('code')
            ->get(['code','module','label']);

        return view('pages.core.menus.edit', [
            'title' => 'Edit Menu',
            'menus' => $menus,
            'menu' => $menu,
            'parents' => $parents,
            'permissions' => $permissions,
        ]);
    }

    public function update(Request $request, int $id, AuditService $auditService)
    {
        $menu = DB::table('menus')->where('id', $id)->first();
        if (!$menu) return redirect()->route('core.menus.index')->with('error', 'Menu tidak ditemukan');

        $data = $request->validate([
            'title' => ['required','string','max:100'],
            'path' => ['nullable','string','max:255'],
            'icon' => ['nullable','string','max:100'],
            'module' => ['nullable','string','max:100'],
            'parent_id' => ['nullable','integer','exists:menus,id'],
            'sort_order' => ['nullable','integer','min:0'],
            'is_active' => ['nullable','boolean'],
            'permission_code' => ['nullable','string','max:150'],
        ]);

        if (!empty($data['permission_code'])) {
            $exists = DB::table('permissions')->where('code', $data['permission_code'])->exists();
            if (!$exists) {
                return back()->withErrors(['permission_code' => 'permission_code tidak ditemukan'])->withInput();
            }
        }

        if (isset($data['parent_id']) && (int)$data['parent_id'] === $id) {
            return back()->withErrors(['parent_id' => 'parent_id tidak boleh sama dengan menu itu sendiri'])->withInput();
        }

        $before = $menu;

        DB::table('menus')->where('id', $id)->update([
            'title' => $data['title'],
            'path' => $data['path'] ?? null,
            'icon' => $data['icon'] ?? null,
            'module' => $data['module'] ?? null,
            'parent_id' => $data['parent_id'] ?? null,
            'sort_order' => $data['sort_order'] ?? 0,
            'is_active' => $data['is_active'] ?? true,
            'permission_code' => $data['permission_code'] ?? null,
            'updated_at' => now(),
        ]);

        $after = DB::table('menus')->where('id', $id)->first();

        // ✅ AUDIT LOG: update menu
        $auditService->log(
            $request->user()->id,
            'update',
            'core.menus',
            'Menu',
            $id,
            'Update menu',
            [
                'before' => [
                    'title' => $before->title,
                    'path' => $before->path,
                    'icon' => $before->icon,
                    'module' => $before->module,
                    'parent_id' => $before->parent_id,
                    'sort_order' => $before->sort_order,
                    'permission_code' => $before->permission_code,
                    'is_active' => (bool)$before->is_active,
                ],
                'after' => [
                    'title' => $after->title,
                    'path' => $after->path,
                    'icon' => $after->icon,
                    'module' => $after->module,
                    'parent_id' => $after->parent_id,
                    'sort_order' => $after->sort_order,
                    'permission_code' => $after->permission_code,
                    'is_active' => (bool)$after->is_active,
                ],
            ],
            $request->ip(),
            $request->userAgent()
        );

        return redirect()->route('core.menus.index')->with('success', 'Menu berhasil diupdate');
    }

    public function toggle(Request $request, int $id, AuditService $auditService)
    {
        $menu = DB::table('menus')->where('id', $id)->first();
        if (!$menu) return redirect()->route('core.menus.index')->with('error', 'Menu tidak ditemukan');

        $newIsActive = !$menu->is_active;

        DB::table('menus')->where('id', $id)->update([
            'is_active' => $newIsActive,
            'updated_at' => now(),
        ]);

        // ✅ AUDIT LOG: toggle
        $auditService->log(
            $request->user()->id,
            'toggle',
            'core.menus',
            'Menu',
            $id,
            'Toggle menu active',
            [
                'title' => $menu->title,
                'path' => $menu->path,
                'new_is_active' => $newIsActive,
            ],
            $request->ip(),
            $request->userAgent()
        );

        return back()->with('success', 'Status menu diubah');
    }

    public function destroy(Request $request, int $id, AuditService $auditService)
    {
        $menu = DB::table('menus')->where('id', $id)->first();
        if (!$menu) return redirect()->route('core.menus.index')->with('error', 'Menu tidak ditemukan');

        $children = DB::table('menus')->where('parent_id', $id)->get(['id','title','path']);

        DB::transaction(function () use ($id) {
            DB::table('menus')->where('parent_id', $id)->delete();
            DB::table('menus')->where('id', $id)->delete();
        });

        // ✅ AUDIT LOG: delete
        $auditService->log(
            $request->user()->id,
            'delete',
            'core.menus',
            'Menu',
            $id,
            'Delete menu',
            [
                'title' => $menu->title,
                'path' => $menu->path,
                'deleted_children' => $children->map(fn($c) => [
                    'id' => $c->id,
                    'title' => $c->title,
                    'path' => $c->path,
                ])->all(),
            ],
            $request->ip(),
            $request->userAgent()
        );

        return back()->with('success', 'Menu berhasil dihapus');
    }

    private function menusFor(int $userId, MenuService $menuService, PermissionService $permissionService): array
    {
        if ($menuService->isSuperAdmin($userId)) {
            return $menuService->getMenuTreeForUser($userId, null);
        }

        $allowed = $permissionService->getEffectivePermissions($userId);
        return $menuService->getMenuTreeForUser($userId, $allowed);
    }

    private function buildTree($flat): array
    {
        $items = [];
        foreach ($flat as $m) {
            $items[$m->id] = [
                'id' => $m->id,
                'title' => $m->title,
                'parent_id' => $m->parent_id,
                'sort_order' => (int)$m->sort_order,
                'is_active' => (bool)$m->is_active,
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
            foreach ($nodes as &$n) if (!empty($n['children'])) $sortFn($n['children']);
        };
        $sortFn($tree);

        return $tree;
    }
}
