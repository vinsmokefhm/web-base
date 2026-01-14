<?php

namespace App\Http\Controllers\Web\Core;

use App\Http\Controllers\Controller;
use App\Services\MenuService;
use App\Services\PermissionService;
use App\Services\HrisApiService;  // ✅ Tambahkan ini
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use App\Services\AuditService;
use App\Services\SuperAdminProtectionService;

class UserPageController extends Controller
{
    protected $hrisService;  // ✅ Tambahkan property

    // ✅ Inject HrisApiService di constructor
    public function __construct(HrisApiService $hrisService)
    {
        $this->hrisService = $hrisService;
    }

    public function index(Request $request, MenuService $menuService, PermissionService $permissionService)
    {
        $user = $request->user();
        $menus = $this->menusFor($user->id, $menuService, $permissionService);

        $q = $request->query('q');

        $users = DB::table('users')
            ->when($q, function ($query) use ($q) {
                $query->where('employee_id', 'like', "%{$q}%")
                    ->orWhere('name', 'like', "%{$q}%");
            })
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        $roles = DB::table('roles')->orderBy('name')->get(['id','name','label']);

        // roles per user
        $userIds = $users->pluck('id')->all();
        $rolesByUser = DB::table('user_roles')
            ->join('roles', 'roles.id', '=', 'user_roles.role_id')
            ->whereIn('user_roles.user_id', $userIds)
            ->get(['user_roles.user_id','roles.id as role_id','roles.name','roles.label'])
            ->groupBy('user_id');

        $superAdminRoleId = DB::table('roles')->where('name','super_admin')->value('id');

        $activeSuperAdmins = collect();
        if($superAdminRoleId){
            $activeSuperAdmins = DB::table('user_roles as ur')
                ->join('users as u', 'u.id', '=', 'ur.user_id')
                ->where('ur.role_id', $superAdminRoleId)
                ->where('u.is_active',1)
                ->select('ur.user_id')
                ->distinct()
                ->pluck('ur.user_id');
        }

        $lastSuperAdminUserId = $activeSuperAdmins->count() === 1 ? (int) $activeSuperAdmins->first() : null;

        return view('pages.core.users.index', [
            'title' => 'Core - Users',
            'menus' => $menus,
            'users' => $users,
            'roles' => $roles,
            'rolesByUser' => $rolesByUser,
            'lastSuperAdminUserId' => $lastSuperAdminUserId,
            'q' => $q,
        ]);
    }

    // ✅ UPDATE METHOD CREATE
    public function create(Request $request, MenuService $menuService, PermissionService $permissionService)
    {
        $user = $request->user();
        $menus = $this->menusFor($user->id, $menuService, $permissionService);

        $roles = DB::table('roles')->orderBy('name')->get(['id','name','label']);

        // ✅ Ambil data karyawan dari HRIS API
        $karyawan = [];
        $karyawanError = null;

        try {
            $result = $this->hrisService->getKaryawan();

            if ($result['success'] && isset($result['data']['data'])) {
                $karyawan = $result['data']['data'];
            } else {
                $karyawanError = $result['error'] ?? 'Gagal mengambil data karyawan dari HRIS';
            }
        } catch (\Exception $e) {
            $karyawanError = 'Error: ' . $e->getMessage();
        }

        return view('pages.core.users.create', [
            'title' => 'Tambah User',
            'menus' => $menus,
            'roles' => $roles,
            'karyawan' => $karyawan,  // ✅ Kirim data karyawan ke view
            'karyawanError' => $karyawanError,  // ✅ Kirim error jika ada
        ]);
    }

    public function store(Request $request, PermissionService $permissionService, AuditService $auditService)
    {
        $data = $request->validate([
            'employee_id' => ['required','string','max:50','unique:users,employee_id'],
            'name' => ['required','string','max:255'],
            'is_active' => ['nullable','boolean'],
            'role_ids' => ['nullable','array'],
            'role_ids.*' => ['integer','exists:roles,id'],
        ]);

        $passwordDefault = 'system';

        $userId = DB::transaction(function () use ($data, $passwordDefault) {
            $userId = DB::table('users')->insertGetId([
                'employee_id' => $data['employee_id'],
                'name' => $data['name'],
                'password' => Hash::make($passwordDefault),

                'is_active' => $data['is_active'] ?? true,

                // ✅ First login must change password
                'must_change_password' => 1,
                'password_changed_at' => null,

                'created_at' => now(),
                'updated_at' => now(),
            ]);

            // ✅ kalau role_ids kosong, default ke staff
            $roleIds = $data['role_ids'] ?? [];

            if (empty($roleIds)) {
                $staffRoleId = DB::table('roles')->where('name', 'staff')->value('id');
                if ($staffRoleId) {
                    $roleIds = [$staffRoleId];
                }
            }

            foreach ($roleIds as $rid) {
                DB::table('user_roles')->insert([
                    'user_id' => $userId,
                    'role_id' => $rid,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            return $userId;
        });

        $permissionService->forgetCache($userId);

        // ✅ AUDIT LOG: create user
        $auditService->log(
            $request->user()->id,
            'create',
            'core.users',
            'User',
            $userId,
            'Create user',
            [
                'employee_id' => $data['employee_id'],
                'name' => $data['name'],
                'role_ids' => $data['role_ids'] ?? [],
                'default_password' => 'system',
            ],
            $request->ip(),
            $request->userAgent()
        );

        return redirect()->route('core.users.index')->with('success', 'User berhasil dibuat');
    }

    public function toggle(
        Request $request,
        int $id,
        PermissionService $permissionService,
        AuditService $auditService,
        SuperAdminProtectionService $superAdminGuard
    ) {
        $u = DB::table('users')->where('id', $id)->first();
        if (!$u) return back()->with('error', 'User tidak ditemukan');

        $newIsActive = !$u->is_active;

        try {
            $superAdminGuard->assertNotDeactivatingLastSuperAdmin($id, (bool)$newIsActive);

            DB::table('users')->where('id', $id)->update([
                'is_active' => $newIsActive,
                'updated_at' => now(),
            ]);

            $permissionService->forgetCache($id);

            $auditService->log(
                $request->user()->id,
                'toggle',
                'core.users',
                'User',
                $id,
                'Toggle user active',
                [
                    'employee_id' => $u->employee_id,
                    'name' => $u->name,
                    'new_is_active' => $newIsActive,
                    'result' => 'allowed',
                ],
                $request->ip(),
                $request->userAgent()
            );

            return back()->with('success', 'Status user diubah');

        } catch (\Throwable $e) {
            $auditService->log(
                $request->user()->id,
                'toggle_denied',
                'core.users',
                'User',
                $id,
                'Toggle user active denied (last super_admin protection)',
                [
                    'employee_id' => $u->employee_id,
                    'name' => $u->name,
                    'attempt_new_is_active' => $newIsActive,
                    'reason' => $e->getMessage(),
                    'result' => 'denied',
                ],
                $request->ip(),
                $request->userAgent()
            );

            return back()->with('error', $e->getMessage());
        }
    }

    public function syncRoles(
        Request $request,
        int $id,
        PermissionService $permissionService,
        AuditService $auditService,
        SuperAdminProtectionService $superAdminGuard
    ) {
        $data = $request->validate([
            'role_ids' => ['nullable','array'],
            'role_ids.*' => ['integer','exists:roles,id'],
        ]);

        $u = DB::table('users')->where('id', $id)->first();
        if (!$u) return back()->with('error', 'User tidak ditemukan');

        $roleIds = $data['role_ids'] ?? [];

        try {
            $superAdminGuard->assertNotRemovingLastSuperAdmin($id, $roleIds);

            DB::transaction(function () use ($id, $roleIds) {
                DB::table('user_roles')->where('user_id', $id)->delete();
                foreach ($roleIds as $rid) {
                    DB::table('user_roles')->insert([
                        'user_id' => $id,
                        'role_id' => $rid,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }
            });

            $permissionService->forgetCache($id);

            $roleNames = DB::table('roles')->whereIn('id', $roleIds)->pluck('name')->all();

            $auditService->log(
                $request->user()->id,
                'sync_roles',
                'core.users',
                'User',
                $id,
                'Sync user roles',
                [
                    'employee_id' => $u->employee_id,
                    'name' => $u->name,
                    'role_ids' => $roleIds,
                    'role_names' => $roleNames,
                    'result' => 'allowed',
                ],
                $request->ip(),
                $request->userAgent()
            );

            return back()->with('success', 'Role user diperbarui');

        } catch (\Throwable $e) {
            $roleNames = DB::table('roles')->whereIn('id', $roleIds)->pluck('name')->all();

            $auditService->log(
                $request->user()->id,
                'sync_roles_denied',
                'core.users',
                'User',
                $id,
                'Sync user roles denied (last super_admin protection)',
                [
                    'employee_id' => $u->employee_id,
                    'name' => $u->name,
                    'attempt_role_ids' => $roleIds,
                    'attempt_role_names' => $roleNames,
                    'reason' => $e->getMessage(),
                    'result' => 'denied',
                ],
                $request->ip(),
                $request->userAgent()
            );

            return back()->with('error', $e->getMessage());
        }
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
