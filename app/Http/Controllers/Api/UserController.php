<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\PermissionService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class UserController extends Controller
{  // ✅ Tambahkan kurung kurawal buka ini!

    /**
     * GET /api/users
     * List user + roles
     */  // ✅ Perbaiki komentar (hapus huruf 'c')
    public function index(Request $request)
    {
        $q = $request->query('q');

        $users = DB::table('users')
            ->when($q, function ($query) use ($q) {
                $query->where('users.employee_id', 'like', "%{$q}%")
                    ->orWhere('users.name', 'like', "%{$q}%");
            })
            ->orderBy('users.id', 'desc')
            ->limit(200)
            ->get(['users.id', 'users.employee_id', 'users.name', 'users.is_active', 'users.created_at']);

        $userIds = $users->pluck('id')->all();

        $rolesByUser = DB::table('user_roles')
            ->join('roles', 'roles.id', '=', 'user_roles.role_id')
            ->whereIn('user_roles.user_id', $userIds)
            ->get(['user_roles.user_id', 'roles.id as role_id', 'roles.name as role_name', 'roles.label as role_label'])
            ->groupBy('user_id');

        $result = $users->map(function ($u) use ($rolesByUser) {
            $roles = $rolesByUser[$u->id] ?? collect();
            return [
                'id' => $u->id,
                'employee_id' => $u->employee_id,
                'name' => $u->name,
                'is_active' => (bool) $u->is_active,
                'roles' => $roles->map(fn($r) => [
                    'id' => $r->role_id,
                    'name' => $r->role_name,
                    'label' => $r->role_label,
                ])->values(),
                'created_at' => $u->created_at,
            ];
        });

        return response()->json(['data' => $result]);
    }

    /**
     * POST /api/users
     * Create user (manual dulu, nanti HRIS)
     */
    public function store(Request $request)
    {
        $data = $request->validate([
            'employee_id' => ['required', 'string', 'max:50', 'unique:users,employee_id'],
            'name' => ['required', 'string', 'max:255'],
            'is_active' => ['nullable', 'boolean'],
            'role_ids' => ['nullable', 'array'],
            'role_ids.*' => ['integer', 'exists:roles,id'],
        ]);

        $passwordDefault = 'system'; // bisa pindah ke config nanti

        $userId = DB::transaction(function () use ($data, $passwordDefault) {
            $userId = DB::table('users')->insertGetId([
                'employee_id' => $data['employee_id'],
                'name' => $data['name'],
                'password' => bcrypt($passwordDefault),
                'is_active' => $data['is_active'] ?? true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            // assign roles kalau ada
            $roleIds = $data['role_ids'] ?? [];
            foreach ($roleIds as $rid) {
                DB::table('user_roles')->updateOrInsert(
                    ['user_id' => $userId, 'role_id' => $rid],
                    ['created_at' => now(), 'updated_at' => now()]
                );
            }

            return $userId;
        });

        // clear permission cache
        app(PermissionService::class)->forgetCache($userId);

        return response()->json([
            'message' => 'User created',
            'id' => $userId,
        ], 201);
    }

    /**
     * PUT /api/users/{id}
     * Update basic fields (name, is_active)
     */
    public function update(Request $request, int $id)
    {
        $data = $request->validate([
            'employee_id' => ['sometimes', 'string', 'max:50', Rule::unique('users', 'employee_id')->ignore($id)],
            'name' => ['sometimes', 'string', 'max:255'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        $exists = DB::table('users')->where('id', $id)->exists();
        if (!$exists) {
            return response()->json(['message' => 'User not found'], 404);
        }

        DB::table('users')->where('id', $id)->update(array_merge(
            $data,
            ['updated_at' => now()]
        ));

        app(PermissionService::class)->forgetCache($id);

        return response()->json(['message' => 'User updated']);
    }

    /**
     * PUT /api/users/{id}/roles
     * Replace roles user
     */
    public function syncRoles(Request $request, int $id)
    {
        $data = $request->validate([
            'role_ids' => ['required', 'array'],
            'role_ids.*' => ['integer', 'exists:roles,id'],
        ]);

        $exists = DB::table('users')->where('id', $id)->exists();
        if (!$exists) {
            return response()->json(['message' => 'User not found'], 404);
        }

        DB::transaction(function () use ($id, $data) {
            DB::table('user_roles')->where('user_id', $id)->delete();

            foreach ($data['role_ids'] as $rid) {
                DB::table('user_roles')->insert([
                    'user_id' => $id,
                    'role_id' => $rid,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        });

        app(PermissionService::class)->forgetCache($id);

        return response()->json(['message' => 'Roles synced']);
    }

    /**
     * DELETE /api/users/{id}
     * Recommended: soft-disable (set is_active=false) instead of hard delete
     */
    public function destroy(Request $request, int $id)
    {
        $exists = DB::table('users')->where('id', $id)->exists();
        if (!$exists) {
            return response()->json(['message' => 'User not found'], 404);
        }

        DB::table('users')->where('id', $id)->update([
            'is_active' => false,
            'updated_at' => now(),
        ]);

        app(PermissionService::class)->forgetCache($id);

        return response()->json(['message' => 'User disabled']);
    }
}  // ✅ Kurung kurawal tutup sudah ada
