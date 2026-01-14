<?php

use App\Http\Controllers\Api\RoleController;
use App\Http\Controllers\Api\PermissionController;
use App\Http\Controllers\Api\MenuController;

Route::middleware(['auth'])->group(function () {

    // Menu builder
    Route::get('/menus', [MenuController::class, 'index'])
        ->middleware('permission:core.menus.view');

    Route::get('/menus/flat', [MenuController::class, 'flat'])
        ->middleware('permission:core.menus.view');

    Route::post('/menus', [MenuController::class, 'store'])
        ->middleware('permission:core.menus.create');

    Route::put('/menus/{id}', [MenuController::class, 'update'])
        ->middleware('permission:core.menus.update');

    Route::put('/menus/{id}/toggle', [MenuController::class, 'toggle'])
        ->middleware('permission:core.menus.update');

    Route::delete('/menus/{id}', [MenuController::class, 'destroy'])
        ->middleware('permission:core.menus.delete');
});
