<?php

declare(strict_types=1);

namespace App\Modules\Stock\Application;

use App\Modules\Invoicing\Application\Contracts\SellerInvoices;
use App\Modules\Payments\Application\Contracts\Collections;
use App\Modules\Stock\Application\Ports\Custodies;
use DateTimeImmutable;

/**
 * The cash a seller still has to hand over: everything ever taken, less everything already asked for.
 * Counting by balance and not by date means an invoice that arrives late is neither lost nor counted twice.
 */
final readonly class SellerCash
{
    public function __construct(private SellerInvoices $invoices, private Collections $collections, private Custodies $custodies) {}

    public function dueMinor(int $sellerId): int
    {
        return $this->dueOf([$sellerId])[$sellerId];
    }

    /**
     * @param  list<int>  $sellerIds
     * @return array<int, int> by seller id, one for each
     */
    public function dueOf(array $sellerIds): array
    {
        $atSale = $this->invoices->takenAtSale($sellerIds);
        $collected = $this->collections->collectedBy($sellerIds);
        $settled = $this->custodies->settledCash($sellerIds);
        $due = [];

        foreach ($sellerIds as $id) {
            $due[$id] = ($atSale[$id] ?? 0) + ($collected[$id] ?? 0) - ($settled[$id]['cash_minor'] ?? 0);
        }

        return $due;
    }

    /**
     * Where the due cash came from since each seller's last settlement.
     *
     * @param  list<int>  $sellerIds
     * @return array<int, array{cash_sales_minor: int, down_payments_minor: int, collections_minor: int, total_minor: int}> by seller id, one for each
     */
    public function breakdownOf(array $sellerIds): array
    {
        $settled = $this->custodies->settledCash($sellerIds);
        $atSale = $this->invoices->takenAtSaleAfter(array_map(
            fn (int $id): ?DateTimeImmutable => $settled[$id]['last_at'] ?? null,
            array_combine($sellerIds, $sellerIds),
        ));

        return array_combine($sellerIds, array_map(function (int $due, int $id) use ($atSale): array {
            $cash = $atSale[$id]['cash'] ?? 0;
            $down = $atSale[$id]['installments'] ?? 0;

            // The rest, so the parts always add up to what the settlement will ask for. Below zero after a correction of settled money.
            return ['cash_sales_minor' => $cash, 'down_payments_minor' => $down, 'collections_minor' => $due - $cash - $down, 'total_minor' => $due];
        }, $this->dueOf($sellerIds), $sellerIds));
    }
}
