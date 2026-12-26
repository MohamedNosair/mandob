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

    /** @return list<array{id: int, sku: string, name: string, unit_price_minor: int}> */
    public function activeProducts(): array;
}
