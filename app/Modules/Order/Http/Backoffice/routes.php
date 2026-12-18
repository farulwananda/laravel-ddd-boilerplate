<?php

use App\Modules\Order\Contracts\OrderPermission;
use App\Modules\Order\Http\Backoffice\Controllers\OrderController;
use Illuminate\Support\Facades\Route;

Route::apiResource('orders', OrderController::class)
    ->only(['index', 'show'])
    ->middleware('can:'.OrderPermission::View->value);
