<?php

namespace App\Modules\Catalog\Contracts;

/**
 * Product details frozen at the moment another module used them (for example an order line).
 */
final readonly class ProductSnapshot
{
    public function __construct(
        public int $id,
        public string $publicId,
        public string $name,
        public int $price,
    ) {}
}
