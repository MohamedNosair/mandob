<?php

declare(strict_types=1);

namespace App\Modules\Sync\Application\UseCases;

use App\Modules\Catalog\Application\Contracts\ProductCatalog;
use App\Modules\Customers\Application\Contracts\CustomerDirectory;
use App\Modules\Invoicing\Application\Contracts\SellerInvoices;
use App\Modules\Payments\Application\Contracts\Collections;
use App\Modules\Stock\Application\Contracts\StockLedger;

/** Everything a seller needs to work for days without internet. */
final readonly class CollectRouteData
{
    /** More than any seller sells in a day, so the day's figures are complete on every phone. */
    private const int LATEST = 200;

    public function __construct(
        private ProductCatalog $catalog,
        private CustomerDirectory $customers,
        private StockLedger $stock,
        private SellerInvoices $invoices,
        private Collections $collections,
    ) {}

    /** @return array<string, mixed> */
    public function handle(int $sellerId): array
    {
        $custody = $this->stock->currentCustody($sellerId);

        return [
            'products' => $this->catalog->sellableProducts(array_column($custody->lines ?? [], 'product_id')),
            'customers' => $this->customers->activeCustomers(),
            'areas' => $this->customers->areas(),
            'custody' => $custody === null ? null : [
                'assignment_id' => $custody->assignmentId,
                'business_date' => $custody->businessDate,
                'lines' => $custody->lines,
            ],
            'open_invoices' => $this->named($this->invoices->unpaid($sellerId)),
            'latest_invoices' => $this->named($this->invoices->latest($sellerId, self::LATEST)),
            'latest_collections' => $this->collections->latestOf($sellerId, self::LATEST),
        ];
    }

    /**
     * @param  list<array<string, mixed>>  $invoices
     * @return list<array<string, mixed>>
     */
    private function named(array $invoices): array
    {
        $names = $this->customers->names(array_values(array_unique(array_column($invoices, 'customer_id'))));

        return array_map(fn (array $invoice): array => [...$invoice, 'customer_name' => $names[$invoice['customer_id']]], $invoices);
    }
}
