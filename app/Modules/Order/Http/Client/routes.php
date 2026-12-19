<?php

use App\Modules\Auth\Contracts\AuthMiddleware;
use App\Modules\Order\Http\Client\Controllers\OrderController;
use App\Shared\Http\Middleware\Idempotency;
use Illuminate\Support\Facades\Route;

Route::middleware(AuthMiddleware::ACCESS_TOKEN)->group(function (): void {
    Route::apiResource('orders', OrderController::class)->only(['index', 'show']);
    Route::post('orders', [OrderController::class, 'store'])->middleware(Idempotency::ALIAS)->name('orders.store');
});
