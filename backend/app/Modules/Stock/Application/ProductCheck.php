<?php

declare(strict_types=1);

namespace App\Modules\Stock\Application;

use App\Modules\Catalog\Application\Contracts\ProductCatalog;
use App\Shared\Exceptions\BusinessRuleException;

final readonly class ProductCheck
{
    public function __construct(private ProductCatalog $catalog) {}

    /** @param list<int> $productIds */
    public function refuseUnavailable(array $productIds): void
    {
        $products = $this->catalog->find($productIds);

        foreach ($productIds as $id) {
            if (! isset($products[$id]) || ! $products[$id]->isActive) {
                throw BusinessRuleException::because('items', 'stock.product', ['name' => $products[$id]->name ?? '#'.$id]);
            }
        }
    }

    public function name(int $productId): string
    {
        return $this->catalog->find([$productId])[$productId]->name;
    }
}
