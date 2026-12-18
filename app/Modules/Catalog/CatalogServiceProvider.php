<?php

namespace App\Modules\Catalog;

use App\Modules\Catalog\Application\Services\EloquentProductCatalog;
use App\Modules\Catalog\Contracts\ProductCatalog;
use App\Modules\ModuleServiceProvider;

class CatalogServiceProvider extends ModuleServiceProvider
{
    public function register(): void
    {
        $this->app->bind(ProductCatalog::class, EloquentProductCatalog::class);
    }
}
