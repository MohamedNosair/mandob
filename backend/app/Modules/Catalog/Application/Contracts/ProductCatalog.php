<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\Contracts;

interface ProductCatalog
{
    /**
     * Inactive products are included: they may have been sold before the device heard about it.
     *
     * @param  list<int>  $ids
     * @return array<int, CatalogProduct> keyed by id; unknown ids are absent
     */
    public function find(array $ids): array;

    /**
     * What a seller can sell: every active product, and the given ones even when they were stopped.
     *
     * @param  list<int>  $heldIds
     * @return list<array{id: int, sku: string|null, name: string, unit_price_minor: int}>
     */
    public function sellableProducts(array $heldIds): array;
}
