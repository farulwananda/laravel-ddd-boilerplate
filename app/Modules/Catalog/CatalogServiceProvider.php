<?php

namespace App\Modules\Catalog;

use App\Modules\Catalog\Application\Listeners\ReleaseStockWhenOrderExpired;
use App\Modules\Catalog\Application\Services\EloquentProductCatalog;
use App\Modules\Catalog\Contracts\ProductCatalog;
use App\Modules\ModuleServiceProvider;
use App\Modules\Order\Events\OrderExpired;
use App\Shared\Messaging\Outbox;

class CatalogServiceProvider extends ModuleServiceProvider
{
    public function register(): void
    {
        $this->app->bind(ProductCatalog::class, EloquentProductCatalog::class);
    }

    protected function bootModule(): void
    {
        $this->app->make(Outbox::class)->subscribe(OrderExpired::class, ReleaseStockWhenOrderExpired::class);
    }
}
