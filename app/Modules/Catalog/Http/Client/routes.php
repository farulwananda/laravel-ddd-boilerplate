<?php

use App\Modules\Catalog\Http\Client\Controllers\CategoryController;
use App\Modules\Catalog\Http\Client\Controllers\ProductController;
use Illuminate\Support\Facades\Route;

Route::apiResource('categories', CategoryController::class)->only(['index', 'show']);
Route::apiResource('products', ProductController::class)->only(['index', 'show']);
