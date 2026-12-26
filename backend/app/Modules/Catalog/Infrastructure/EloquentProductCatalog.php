<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Infrastructure;

use App\Modules\Catalog\Application\Contracts\CatalogProduct;
use App\Modules\Catalog\Application\Contracts\ProductCatalog;
use App\Modules\Catalog\Infrastructure\Models\Product;
use App\Shared\Numbers\Decimal;
use Illuminate\Database\Eloquent\Builder;

final class EloquentProductCatalog implements ProductCatalog
{
    public function find(array $ids): array
    {
        return Product::query()
            ->whereKey($ids)
            ->get(['id', 'name', 'unit_price', 'is_active'])
            ->mapWithKeys(fn (Product $product): array => [
                $product->id => new CatalogProduct($product->id, $product->name, Decimal::minor($product->unit_price), $product->is_active),
            ])
            ->all();
    }

    public function sellableProducts(array $heldIds): array
    {
        return array_values(Product::query()
            ->where(fn (Builder $query) => $query->where('is_active', true)->orWhereIn('id', $heldIds))
            ->orderBy('id')
            ->get(['id', 'sku', 'name', 'unit_price'])
            ->map(fn (Product $product): array => [
                'id' => $product->id,
                'sku' => $product->sku,
                'name' => $product->name,
                'unit_price_minor' => Decimal::minor($product->unit_price),
            ])
            ->all());
    }
}
