<?php

namespace App\Modules\Catalog\Contracts;

/**
 * Public API of the Catalog module for other modules.
 */
interface ProductCatalog
{
    /**
     * Take the given quantities out of stock, all or nothing.
     *
     * @param  array<string, int>  $quantitiesByProductId  product public id => quantity
     * @return array<string, ProductSnapshot> keyed by product public id
     *
     * @throws ProductUnavailable
     */
    public function reserveStock(array $quantitiesByProductId): array;

    /**
     * Put reserved quantities back in stock (an order that was not paid). Products deleted since are skipped.
     *
     * @param  array<string, int>  $quantitiesByProductId  product public id => quantity
     */
    public function releaseStock(array $quantitiesByProductId): void;
}
