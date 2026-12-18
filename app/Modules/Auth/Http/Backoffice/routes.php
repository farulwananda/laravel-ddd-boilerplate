<?php

use App\Modules\Auth\Contracts\AuthPermission;
use App\Modules\Auth\Http\Backoffice\Controllers\MeController;
use App\Modules\Auth\Http\Backoffice\Controllers\RoleController;
use App\Modules\Auth\Http\Backoffice\Controllers\UserController;
use App\Modules\Auth\Http\Backoffice\Controllers\UserRoleController;
use Illuminate\Support\Facades\Route;

Route::get('me', MeController::class)->name('me');

Route::middleware('can:'.AuthPermission::ViewUsers->value)->group(function (): void {
    Route::get('roles', [RoleController::class, 'index'])->name('roles.index');
    Route::apiResource('users', UserController::class)->only(['index', 'show']);
});

Route::put('users/{user}/roles', [UserRoleController::class, 'update'])
    ->middleware('can:'.AuthPermission::ManageUsers->value)
    ->name('users.roles.update');
