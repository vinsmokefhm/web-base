<?php

namespace App\Http\Controllers\Web\Core;

use App\Http\Controllers\Controller;
use App\Services\MenuService;
use App\Services\PermissionService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use App\Services\AuditService;

class RolePageController extends Controller
{
    public function index(Request $request, MenuService $menuService, PermissionService $permissionService)
    {
        $user = $request->user();
        $menus = $this->menusFor($user->id, $menuService, $permissionService);

        $roles = DB::table('roles')->orderBy('id')->get(['id','name','label','is_system','created_at']);

        return view('pages.core.roles.index', [
            'title' => 'Core - Roles',
            'menus' => $menus,
            'roles' => $roles,
        ]);
    }

    public function create(Request $request, MenuService $menuService, PermissionService $permissionService)
    {
        $user = $request->user();
        $menus = $this->menusFor($user->id, $menuService, $permissionService);

        return view('pages.core.roles.create', [
            'title' => 'Tambah Role',
            'menus' => $menus,
        ]);
    }

    public function store(Request $request, AuditService $auditService)
    {
        $data = $request->validate([
            'name' => ['required','string','max:50','unique:roles,name'],
            'label' => ['nullable','string','max:100'],
        ]);

        DB::table('roles')->insert([
            'name' => $data['name'],
            'label' => $data['label'] ?? null,
            'is_system' => false,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $roleId = DB::table('roles')->where('name', $data['name'])->value('id');

        // ✅ AUDIT LOG: create role
        $auditService->log(
            $request->user()->id,
            'create',
            'core.roles',
            'Role',
            (int) $roleId,
            'Create role',
            ['name' => $data['name'], 'label' => $data['label'] ?? null],
            $request->ip(),
            $request->userAgent()
        );


        return redirect()->route('core.roles.index')->with('success', 'Role berhasil dibuat');
    }

    public function edit(Request $request, MenuService $menuService, PermissionService $permissionService, int $id)
    {
        $role = DB::table('roles')->where('id', $id)->first();
        if (!$role) return redirect()->route('core.roles.index')->with('error', 'Role tidak ditemukan');

        $user = $request->user();
        $menus = $this->menusFor($user->id, $menuService, $permissionService);

        return view('pages.core.roles.edit', [
            'title' => 'Edit Role',
            'menus' => $menus,
            'role' => $role,
        ]);
    }

    public function update(Request $request, int $id, AuditService $auditService)
    {
        $role = DB::table('roles')->where('id', $id)->first();
        if (!$role) return redirect()->route('core.roles.index')->with('error', 'Role tidak ditemukan');

        if ($role->is_system) {
            return redirect()->route('core.roles.index')->with('error', 'System role tidak bisa diedit');
        }

        $data = $request->validate([
            'name' => ['required','string','max:50', \Illuminate\Validation\Rule::unique('roles','name')->ignore($id)],
            'label' => ['nullable','string','max:100'],
        ]);

        DB::table('roles')->where('id', $id)->update([
            'name' => $data['name'],
            'label' => $data['label'] ?? null,
            'updated_at' => now(),
        ]);

        $auditService->log(
            $request->user()->id,
            'update',
            'core.roles',
            'Role',
            $id,
            'Update role',
            [
                'before' => ['name' => $role->name, 'label' => $role->label],
                'after' => ['name' => $data['name'], 'label' => $data['label'] ?? null],
            ],
            $request->ip(),
            $request->userAgent()
        );

        return redirect()->route('core.roles.index')->with('success', 'Role berhasil diupdate');
    }


    public function destroy(Request $request, int $id, AuditService $auditService)
    {
        $role = DB::table('roles')->where('id', $id)->first();
        if (!$role) return redirect()->route('core.roles.index')->with('error', 'Role tidak ditemukan');

        if ($role->is_system) {
            return redirect()->route('core.roles.index')->with('error', 'System role tidak bisa dihapus');
        }

        DB::transaction(function () use ($id) {
            DB::table('role_permissions')->where('role_id', $id)->delete();
            DB::table('user_roles')->where('role_id', $id)->delete();
            DB::table('roles')->where('id', $id)->delete();
        });

        $auditService->log(
            $request->user()->id,
            'delete',
            'core.roles',
            'Role',
            $id,
            'Delete role',
            ['name' => $role->name, 'label' => $role->label],
            $request->ip(),
            $request->userAgent()
        );

        return redirect()->route('core.roles.index')->with('success', 'Role berhasil dihapus');
    }


    public function permissions(Request $request, MenuService $menuService, PermissionService $permissionService, int $id)
    {
        $role = DB::table('roles')->where('id', $id)->first();
        if (!$role) return redirect()->route('core.roles.index')->with('error', 'Role tidak ditemukan');

        $user = $request->user();
        $menus = $this->menusFor($user->id, $menuService, $permissionService);

        $allPermissions = DB::table('permissions')
            ->orderBy('module')
            ->orderBy('code')
            ->get(['id','code','module','label']);

        $assigned = DB::table('role_permissions')
            ->where('role_id', $id)
            ->pluck('permission_id')
            ->flip()
            ->all();

        // group by module
        $grouped = $allPermissions->groupBy('module');

        return view('pages.core.roles.permissions', [
            'title' => 'Assign Permissions',
            'menus' => $menus,
            'role' => $role,
            'grouped' => $grouped,
            'assigned' => $assigned,
        ]);
    }

    public function syncPermissions(Request $request, int $id, PermissionService $permissionService, AuditService $auditService)
    {
        $role = DB::table('roles')->where('id', $id)->first();
        if (!$role) return redirect()->route('core.roles.index')->with('error', 'Role tidak ditemukan');

        $beforeIds = DB::table('role_permissions')
            ->where('role_id', $id)
            ->pluck('permission_id')
            ->all();

        $data = $request->validate([
            'permission_ids' => ['nullable','array'],
            'permission_ids.*' => ['integer','exists:permissions,id'],
        ]);

        $afterIds = $data['permission_ids'] ?? [];

        DB::transaction(function () use ($id, $afterIds) {
            DB::table('role_permissions')->where('role_id', $id)->delete();
            foreach ($afterIds as $pid) {
                DB::table('role_permissions')->insert([
                    'role_id' => $id,
                    'permission_id' => $pid,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        });

        // clear cache permission untuk user yg punya role ini
        $userIds = DB::table('user_roles')->where('role_id', $id)->pluck('user_id');
        foreach ($userIds as $uid) $permissionService->forgetCache($uid);

        $beforeCodes = DB::table('permissions')->whereIn('id', $beforeIds)->pluck('code')->all();
        $afterCodes  = DB::table('permissions')->whereIn('id', $afterIds)->pluck('code')->all();

        $auditService->log(
            $request->user()->id,
            'sync_permissions',
            'core.roles',
            'Role',
            $id,
            'Sync role permissions',
            [
                'role' => ['name' => $role->name, 'label' => $role->label],
                'before_permission_ids' => $beforeIds,
                'after_permission_ids' => $afterIds,
                'before_permission_codes' => $beforeCodes,
                'after_permission_codes' => $afterCodes,
            ],
            $request->ip(),
            $request->userAgent()
        );

        return redirect()->route('core.roles.permissions', $id)->with('success', 'Permissions berhasil disimpan');
    }


    private function menusFor(int $userId, MenuService $menuService, PermissionService $permissionService): array
    {
        if ($menuService->isSuperAdmin($userId)) {
            return $menuService->getMenuTreeForUser($userId, null);
        }

        $allowed = $permissionService->getEffectivePermissions($userId);
        return $menuService->getMenuTreeForUser($userId, $allowed);
    }
}
