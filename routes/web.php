<?php

use Illuminate\Support\Facades\Route;

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\PasswordChangeController;

use App\Http\Controllers\Web\AppController;
use App\Http\Controllers\Web\Core\UserPageController;
use App\Http\Controllers\Web\Core\RolePageController;
use App\Http\Controllers\Web\Core\MenuPageController;

use App\Http\Controllers\API\HrisApiController;

use App\Http\Middleware\ForcePasswordChange;

/*
|--------------------------------------------------------------------------
| Public Routes
|--------------------------------------------------------------------------
*/

// Landing
Route::get('/', function () {
    return redirect()->route('dashboard');
});

// Login
Route::view('/login', 'auth.login')->name('login');
Route::post('/login', [LoginController::class, 'login'])->name('login.submit');

// Logout
Route::post('/logout', [LoginController::class, 'logout'])
    ->middleware('auth')
    ->name('logout');


/*
|--------------------------------------------------------------------------
| Protected Routes
|--------------------------------------------------------------------------
*/
Route::middleware(['auth',  'force_pw_change'])->group(function () {

    /*
    |--------------------------------------------------------------------------
    | Password change (allowed even when must_change_password = true)
    |--------------------------------------------------------------------------
    */
    Route::get('/change-password', [PasswordChangeController::class, 'show'])
        ->name('password.change');

    Route::post('/change-password', [PasswordChangeController::class, 'update'])
        ->name('password.update');


    /*
    |--------------------------------------------------------------------------
    | Dashboard
    |--------------------------------------------------------------------------
    */
    Route::get('/dashboard', [AppController::class, 'dashboard'])
        ->middleware('perm:core.dashboard.view')
        ->name('dashboard');


    /*
    |--------------------------------------------------------------------------
    | Core Module Pages
    |--------------------------------------------------------------------------
    */
    Route::prefix('core')->name('core.')->group(function () {

        // Users
        Route::get('/users', [UserPageController::class, 'index'])
            ->middleware('perm:core.users.view')
            ->name('users.index');

        // (Optional) kalau kamu belum punya view create terpisah, boleh hapus route ini
        Route::get('/users/create', [UserPageController::class, 'create'])
            ->middleware('perm:core.users.create')
            ->name('users.create');

        Route::post('/users', [UserPageController::class, 'store'])
            ->middleware('perm:core.users.create')
            ->name('users.store');

        Route::post('/users/{id}/toggle', [UserPageController::class, 'toggle'])
            ->middleware('perm:core.users.toggle')
            ->name('users.toggle');

        Route::post('/users/{id}/roles', [UserPageController::class, 'syncRoles'])
            ->middleware('perm:core.users.sync_roles')
            ->name('users.roles');


        // Roles
        Route::get('/roles', [RolePageController::class, 'index'])
            ->middleware('perm:core.roles.view')
            ->name('roles.index');

        Route::get('/roles/create', [RolePageController::class, 'create'])
            ->middleware('perm:core.roles.create')
            ->name('roles.create');

        Route::post('/roles', [RolePageController::class, 'store'])
            ->middleware('perm:core.roles.create')
            ->name('roles.store');

        Route::get('/roles/{id}/edit', [RolePageController::class, 'edit'])
            ->middleware('perm:core.roles.update')
            ->name('roles.edit');

        Route::post('/roles/{id}', [RolePageController::class, 'update'])
            ->middleware('perm:core.roles.update')
            ->name('roles.update');

        Route::post('/roles/{id}/delete', [RolePageController::class, 'destroy'])
            ->middleware('perm:core.roles.delete')
            ->name('roles.delete');

        Route::get('/roles/{id}/permissions', [RolePageController::class, 'permissions'])
            ->middleware('perm:core.roles.view')
            ->name('roles.permissions');

        Route::post('/roles/{id}/permissions', [RolePageController::class, 'syncPermissions'])
            ->middleware('perm:core.roles.sync_permissions')
            ->name('roles.permissions.sync');


        // Menus (Builder UI)
        Route::get('/menus', [MenuPageController::class, 'index'])
            ->middleware('perm:core.menus.view')
            ->name('menus.index');

        Route::get('/menus/create', [MenuPageController::class, 'create'])
            ->middleware('perm:core.menus.create')
            ->name('menus.create');

        Route::post('/menus', [MenuPageController::class, 'store'])
            ->middleware('perm:core.menus.create')
            ->name('menus.store');

        Route::get('/menus/{id}/edit', [MenuPageController::class, 'edit'])
            ->middleware('perm:core.menus.update')
            ->name('menus.edit');

        Route::post('/menus/{id}', [MenuPageController::class, 'update'])
            ->middleware('perm:core.menus.update')
            ->name('menus.update');

        Route::post('/menus/{id}/toggle', [MenuPageController::class, 'toggle'])
            ->middleware('perm:core.menus.toggle')
            ->name('menus.toggle');

        Route::post('/menus/{id}/delete', [MenuPageController::class, 'destroy'])
            ->middleware('perm:core.menus.delete')
            ->name('menus.delete');


        // Audit Logs (kalau masih placeholder page, nanti tinggal ganti ke AuditPageController)
        Route::get('/audit', function () {
            return app(AppController::class)->page(
                request(),
                app(\App\Services\MenuService::class),
                app(\App\Services\PermissionService::class),
                'Audit Logs'
            );
        })
            ->middleware('perm:core.audit.view')
            ->name('audit.index');


        // Permissions / Fitur & Fungsi (placeholder sementara)
        Route::get('/permissions', function () {
            return app(AppController::class)->page(
                request(),
                app(\App\Services\MenuService::class),
                app(\App\Services\PermissionService::class),
                'Kelola Fitur & Fungsi'
            );
        })
            ->middleware('perm:core.dashboard.view') // kalau belum ada permission ini, ganti/hapus dulu
            ->name('permissions.index');
    });
});


/*
|--------------------------------------------------------------------------
| HRIS Proxy Routes (for web-base internal use)
|--------------------------------------------------------------------------
*/
Route::prefix('hris')->name('hris.')->group(function () {
    Route::get('/', [HrisApiController::class, 'index'])->name('index');
    Route::get('/health', [HrisApiController::class, 'health'])->name('health');
    Route::get('/karyawan', [HrisApiController::class, 'karyawan'])->name('karyawan');
});


/*
|--------------------------------------------------------------------------
| Fallback
|--------------------------------------------------------------------------
*/
Route::fallback(function () {
    abort(404);
});
