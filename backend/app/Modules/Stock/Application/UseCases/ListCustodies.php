<?php

declare(strict_types=1);

namespace App\Modules\Stock\Application\UseCases;

use App\Modules\Catalog\Application\Contracts\ProductCatalog;
use App\Modules\Identity\Application\Contracts\SellerDirectory;
use App\Modules\Stock\Application\Ports\Custodies;

final readonly class ListCustodies
{
    public function __construct(private Custodies $custodies, private SellerDirectory $sellers, private ProductCatalog $catalog) {}

    /** @return list<array<string, mixed>> */
    public function handle(string $businessDate): array
    {
        $custodies = $this->custodies->onDate($businessDate);
        $sellers = $this->sellers->names(array_column($custodies, 'seller_id'));
        $products = $this->catalog->find(array_values(array_unique(array_column(array_merge(...array_column($custodies, 'lines')), 'product_id'))));

        return array_map(fn (array $custody): array => [
            ...$custody,
            'seller_name' => $sellers[$custody['seller_id']],
            'lines' => array_map(fn (array $line): array => [...$line, 'product_name' => $products[$line['product_id']]->name], $custody['lines']),
        ], $custodies);
    }
}
