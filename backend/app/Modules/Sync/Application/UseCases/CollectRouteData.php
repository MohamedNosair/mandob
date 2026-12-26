<?php

declare(strict_types=1);

namespace App\Modules\Sync\Application\UseCases;

use App\Modules\Catalog\Application\Contracts\ProductCatalog;
use App\Modules\Customers\Application\Contracts\CustomerDirectory;
use App\Modules\Stock\Application\Contracts\StockLedger;

/** Everything a seller needs to work for days without internet. */
final readonly class CollectRouteData
{
    public function __construct(
        private ProductCatalog $catalog,
        private CustomerDirectory $customers,
        private StockLedger $stock,
    ) {}

    /** @return array<string, mixed> */
    public function handle(int $sellerId): array
    {
        $custody = $this->stock->currentCustody($sellerId);

        return [
            'products' => $this->catalog->activeProducts(),
            'customers' => $this->customers->activeCustomers(),
            'areas' => $this->customers->areas(),
            'custody' => $custody === null ? null : [
                'assignment_id' => $custody->assignmentId,
                'business_date' => $custody->businessDate,
                'lines' => $custody->lines,
            ],
        ];
    }
}
