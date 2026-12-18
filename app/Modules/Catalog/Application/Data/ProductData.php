<?php

namespace App\Modules\Catalog\Application\Data;

final readonly class ProductData
{
    public function __construct(
        public int $categoryId,
        public string $name,
        public ?string $description,
        public int $price,
        public int $stock,
        public bool $isActive,
    ) {}
}
