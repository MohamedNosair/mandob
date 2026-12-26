<?php

declare(strict_types=1);

namespace App\Modules\Stock\Application\Contracts;

interface StockLedger
{
    /**
     * Locks the custody, so sales against it are recorded one at a time. Must be the first
     * statement of the transaction. Null when the custody is not this seller's.
     */
    public function lockCustody(int $assignmentId, int $sellerId): ?Custody;

    /**
     * Records the sale even when the seller held less than was sold.
     *
     * @return array<int, int> quantity missing in thousandths, keyed by product id
     */
    public function recordSale(Custody $custody, Sale $sale): array;

    /**
     * Records how a correction changes a sale. Quantities are what was sold on top of it, below zero for less.
     *
     * @return array<int, int> quantity missing in thousandths, keyed by product id
     */
    public function correctSale(Custody $custody, Sale $difference, int $adminId): array;

    /** The seller's latest custody that is not closed. */
    public function currentCustody(int $sellerId): ?CustodyBalance;
}
