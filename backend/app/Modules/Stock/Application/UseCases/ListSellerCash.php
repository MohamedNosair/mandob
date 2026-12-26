<?php

declare(strict_types=1);

namespace App\Modules\Stock\Application\UseCases;

use App\Modules\Identity\Application\Contracts\SellerDirectory;
use App\Modules\Stock\Application\SellerCash;

/** The money sellers carry now, as far as their phones have synced. */
final readonly class ListSellerCash
{
    public function __construct(private SellerDirectory $sellers, private SellerCash $cash) {}

    /** @return list<array{seller_id: int, seller_name: string, cash_sales_minor: int, down_payments_minor: int, collections_minor: int, total_minor: int}> */
    public function handle(): array
    {
        $names = $this->sellers->all();
        $rows = [];

        foreach ($this->cash->breakdownOf(array_keys($names)) as $id => $cash) {
            if (array_filter($cash) !== []) {
                $rows[] = ['seller_id' => $id, 'seller_name' => $names[$id], ...$cash];
            }
        }

        return $rows;
    }
}
