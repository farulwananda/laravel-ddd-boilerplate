<?php

namespace App\Modules\Catalog\Application\Actions;

use App\Modules\Catalog\Application\Data\ProductData;
use App\Modules\Catalog\Domain\Models\Product;
use Illuminate\Support\Str;

final class SaveProductAction
{
    /**
     * Create a product, or update the given one. The slug is set once, on creation.
     */
    public function execute(ProductData $data, ?Product $product = null): Product
    {
        $product ??= new Product(['slug' => Str::slug($data->name).'-'.Str::lower(Str::random(6))]);

        $product->fill([
            'category_id' => $data->categoryId,
            'name' => $data->name,
            'description' => $data->description,
            'price' => $data->price,
            'stock' => $data->stock,
            'is_active' => $data->isActive,
        ])->save();

        return $product;
    }
}
