<?php

namespace App\Modules\Catalog\Contracts;

use RuntimeException;

final class ProductUnavailable extends RuntimeException
{
    public static function notFound(): self
    {
        return new self(__('api.catalog.product_unavailable'));
    }

    public static function insufficientStock(string $productName, int $available): self
    {
        return new self(__('api.catalog.insufficient_stock', ['name' => $productName, 'available' => $available]));
    }
}
