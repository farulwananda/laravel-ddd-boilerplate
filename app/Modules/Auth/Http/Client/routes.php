<?php

use App\Modules\Auth\Contracts\AuthMiddleware;
use App\Modules\Auth\Domain\Enums\TokenAbility;
use App\Modules\Auth\Http\Client\Controllers\AuthController;
use App\Modules\Auth\Http\Client\Controllers\GoogleLoginController;
use App\Modules\Auth\Http\Client\Controllers\PasswordResetController;
use Illuminate\Support\Facades\Route;

Route::prefix('auth')->name('auth.')->group(function (): void {
    Route::middleware('throttle:auth')->group(function (): void {
        Route::post('register', [AuthController::class, 'register'])->name('register');
        Route::post('login', [AuthController::class, 'login'])->name('login');
        Route::post('google', GoogleLoginController::class)->name('google');
        Route::post('forgot-password', [PasswordResetController::class, 'forgot'])->name('password.forgot');
        Route::post('reset-password', [PasswordResetController::class, 'reset'])->name('password.reset');
    });

    Route::post('refresh', [AuthController::class, 'refresh'])
        ->middleware(['throttle:auth', 'auth:sanctum', 'abilities:'.TokenAbility::Refresh->value])
        ->name('refresh');

    Route::middleware(AuthMiddleware::ACCESS_TOKEN)->group(function (): void {
        Route::get('me', [AuthController::class, 'me'])->name('me');
        Route::post('logout', [AuthController::class, 'logout'])->name('logout');
    });
});
