<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use App\Services\PermissionService;

class PermissionMiddleware
{
    public function handle(Request $request, Closure $next, string $code)
    {
        $user = $request->user();
        if (!$user) abort(401);

        $permissionService = app(PermissionService::class);

        // super admin bypass (pakai logic menuService kamu kalau ada)
        if (app(\App\Services\MenuService::class)->isSuperAdmin($user->id)) {
            return $next($request);
        }

        $allowed = $permissionService->getEffectivePermissions($user->id); // array code
        if (!in_array($code, $allowed, true)) {
            abort(403, 'User does not have the right permissions.');
        }

        return $next($request);
    }
}
