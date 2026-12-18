<?php

use App\Modules\Catalog\Contracts\CatalogPermission;
use App\Modules\Catalog\Http\Backoffice\Controllers\CategoryController;
use App\Modules\Catalog\Http\Backoffice\Controllers\ProductController;
use Illuminate\Support\Facades\Route;

Route::middleware('can:'.CatalogPermission::View->value)->group(function (): void {
    Route::apiResource('categories', CategoryController::class)->only(['index', 'show']);
    Route::apiResource('products', ProductController::class)->only(['index', 'show']);
});

Route::middleware('can:'.CatalogPermission::Manage->value)->group(function (): void {
    Route::apiResource('categories', CategoryController::class)->except(['index', 'show']);
    Route::apiResource('products', ProductController::class)->except(['index', 'show']);
});
