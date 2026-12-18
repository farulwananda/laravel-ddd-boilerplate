<?php

use App\Modules\Payment\Contracts\PaymentPermission;
use App\Modules\Payment\Http\Backoffice\Controllers\PaymentController;
use Illuminate\Support\Facades\Route;

Route::apiResource('payments', PaymentController::class)
    ->only(['index', 'show'])
    ->middleware('can:'.PaymentPermission::View->value);
