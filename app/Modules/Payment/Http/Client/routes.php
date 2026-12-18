<?php

use App\Modules\Payment\Http\Client\Controllers\PaymentController;
use App\Shared\Http\Middleware\Idempotency;
use Illuminate\Support\Facades\Route;

Route::middleware('auth.access')->group(function (): void {
    Route::post('orders/{order}/payments', [PaymentController::class, 'store'])->middleware(Idempotency::ALIAS)->name('payments.store');
    Route::get('payments/{payment}', [PaymentController::class, 'show'])->name('payments.show');
});
