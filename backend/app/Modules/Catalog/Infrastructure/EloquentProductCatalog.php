<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Infrastructure;

use App\Modules\Catalog\Application\Contracts\CatalogProduct;
use App\Modules\Catalog\Application\Contracts\ProductCatalog;
use App\Modules\Catalog\Infrastructure\Models\Product;
use App\Shared\Numbers\Decimal;

final class EloquentProductCatalog implements ProductCatalog
{
    public function find(array $ids): array
    {
        return Product::query()
            ->whereKey($ids)
            ->get(['id', 'name', 'unit_price'])
            ->mapWithKeys(fn (Product $product): array => [
                $product->id => new CatalogProduct($product->id, $product->name, Decimal::minor($product->unit_price)),
            ])
            ->all();
    }
}
