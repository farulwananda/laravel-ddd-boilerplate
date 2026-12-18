<?php

namespace App\Modules\Catalog\Application\Services;

use App\Modules\Catalog\Contracts\ProductCatalog;
use App\Modules\Catalog\Contracts\ProductSnapshot;
use App\Modules\Catalog\Contracts\ProductUnavailable;
use App\Modules\Catalog\Domain\Models\Product;
use Illuminate\Support\Facades\DB;

final class EloquentProductCatalog implements ProductCatalog
{
    public function reserveStock(array $quantitiesByProductId): array
    {
        return DB::transaction(function () use ($quantitiesByProductId): array {
            $products = Product::query()
                ->active()
                ->whereIn('public_id', array_map('strval', array_keys($quantitiesByProductId)))
                ->lockForUpdate()
                ->get()
                ->keyBy('public_id');

            $snapshots = [];

            foreach ($quantitiesByProductId as $productId => $quantity) {
                $product = $products->get($productId) ?? throw ProductUnavailable::notFound();

                if ($product->stock < $quantity) {
                    throw ProductUnavailable::insufficientStock($product->name, $product->stock);
                }

                $product->decrement('stock', $quantity);
                $snapshots[$productId] = new ProductSnapshot($product->id, $product->public_id, $product->name, $product->price);
            }

            return $snapshots;
        });
    }

    public function releaseStock(array $quantitiesByProductId): void
    {
        DB::transaction(function () use ($quantitiesByProductId): void {
            foreach ($quantitiesByProductId as $productId => $quantity) {
                Product::where('public_id', (string) $productId)->increment('stock', $quantity);
            }
        });
    }
}
