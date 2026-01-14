<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Services\MenuService;
use App\Services\PermissionService;
use Illuminate\Http\Request;

class AppController extends Controller
{
    public function dashboard(Request $request, MenuService $menuService, PermissionService $permissionService)
    {
        $user = $request->user();
        $menus = $this->menusFor($user->id, $menuService, $permissionService);

        $roleNames = \DB::table('user_roles')
            ->join('roles','roles.id','=','user_roles.role_id')
            ->where('user_roles.user_id', $user->id)
            ->orderBy('roles.name')
            ->pluck('roles.name')
            ->all();

        $stats = [
            'users_total' => (int) \DB::table('users')->count(),
            'users_active' => (int) \DB::table('users')->where('is_active', 1)->count(),
            'roles_total' => (int) \DB::table('roles')->count(),
            'menus_active' => (int) \DB::table('menus')->where('is_active', 1)->count(),
        ];

        $recentAudits = \DB::table('audit_logs')
            ->orderByDesc('id')
            ->limit(8)
            ->get(['id','action','module','summary','created_at']);

        $isSuperAdmin = $menuService->isSuperAdmin($user->id);

        return view('pages.dashboard', [
            'menus' => $menus,
            'title' => 'Dashboard',
            'roleNames' => $roleNames,
            'stats' => $stats,
            'recentAudits' => $recentAudits,
            'isSuperAdmin' => $isSuperAdmin,
        ]);
    }

    public function page(Request $request, MenuService $menuService, PermissionService $permissionService, string $slug)
    {
        $user = $request->user();
        $menus = $this->menusFor($user->id, $menuService, $permissionService);

        // slug cuma buat placeholder view
        return view('pages.placeholder', [
            'menus' => $menus,
            'title' => $slug,
            'slug' => $slug,
        ]);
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
