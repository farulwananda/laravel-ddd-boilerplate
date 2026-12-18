<?php

use App\Modules\Payment\Http\Webhooks\Controllers\DokuVirtualAccountNotificationController;
use Illuminate\Support\Facades\Route;

Route::post('doku/virtual-account/notification', DokuVirtualAccountNotificationController::class)
    ->name('doku.virtual-account.notification');
