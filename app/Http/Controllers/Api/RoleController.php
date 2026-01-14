<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\PermissionService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class RoleController extends Controller
{
    // GET /api/roles
    public function index()
    {
        $roles = DB::table('roles')
            ->orderBy('id')
            ->get(['id', 'name', 'label', 'is_system', 'created_at']);

        return response()->json(['data' => $roles]);
    }

    // POST /api/roles
    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:50', 'unique:roles,name'],
            'label' => ['nullable', 'string', 'max:100'],
        ]);

        $id = DB::table('roles')->insertGetId([
            'name' => $data['name'],
            'label' => $data['label'] ?? null,
            'is_system' => false,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return response()->json(['message' => 'Role created', 'id' => $id], 201);
    }

    // PUT /api/roles/{id}
    public function update(Request $request, int $id)
    {
        $role = DB::table('roles')->where('id', $id)->first();
        if (!$role) {
            return response()->json(['message' => 'Role not found'], 404);
        }

        if ($role->is_system) {
            return response()->json(['message' => 'System role cannot be edited'], 403);
        }

        $data = $request->validate([
            'name' => ['sometimes', 'string', 'max:50', Rule::unique('roles', 'name')->ignore($id)],
            'label' => ['nullable', 'string', 'max:100'],
        ]);

        DB::table('roles')->where('id', $id)->update(array_merge(
            $data,
            ['updated_at' => now()]
        ));

        return response()->json(['message' => 'Role updated']);
    }

    // DELETE /api/roles/{id}
    public function destroy(int $id)
    {
        $role = DB::table('roles')->where('id', $id)->first();
        if (!$role) {
            return response()->json(['message' => 'Role not found'], 404);
        }

        if ($role->is_system) {
            return response()->json(['message' => 'System role cannot be deleted'], 403);
        }

        DB::transaction(function () use ($id) {
            DB::table('role_permissions')->where('role_id', $id)->delete();
            DB::table('user_roles')->where('role_id', $id)->delete();
            DB::table('roles')->where('id', $id)->delete();
        });

        return response()->json(['message' => 'Role deleted']);
    }

    // GET /api/roles/{id}/permissions
    public function permissions(int $id)
    {
        $role = DB::table('roles')->where('id', $id)->first();
        if (!$role) {
            return response()->json(['message' => 'Role not found'], 404);
        }

        $permissions = DB::table('permissions')
            ->leftJoin('role_permissions', function ($join) use ($id) {
                $join->on('permissions.id', '=', 'role_permissions.permission_id')
                    ->where('role_permissions.role_id', $id);
            })
            ->orderBy('permissions.module')
            ->orderBy('permissions.code')
            ->get([
                'permissions.id',
                'permissions.code',
                'permissions.module',
                'permissions.label',
                DB::raw('role_permissions.role_id IS NOT NULL as assigned')
            ]);

        return response()->json([
            'role' => ['id' => $role->id, 'name' => $role->name],
            'permissions' => $permissions,
        ]);
    }

    // PUT /api/roles/{id}/permissions
    public function syncPermissions(Request $request, int $id)
    {
        $data = $request->validate([
            'permission_ids' => ['required', 'array'],
            'permission_ids.*' => ['integer', 'exists:permissions,id'],
        ]);

        $role = DB::table('roles')->where('id', $id)->first();
        if (!$role) {
            return response()->json(['message' => 'Role not found'], 404);
        }

        DB::transaction(function () use ($id, $data) {
            DB::table('role_permissions')->where('role_id', $id)->delete();

            foreach ($data['permission_ids'] as $pid) {
                DB::table('role_permissions')->insert([
                    'role_id' => $id,
                    'permission_id' => $pid,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        });

        // clear permission cache untuk semua user yang punya role ini
        $userIds = DB::table('user_roles')
            ->where('role_id', $id)
            ->pluck('user_id');

        $permissionService = app(PermissionService::class);
        foreach ($userIds as $uid) {
            $permissionService->forgetCache($uid);
        }

        return response()->json(['message' => 'Permissions synced']);
    }
}
