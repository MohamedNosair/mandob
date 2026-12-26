<?php

declare(strict_types=1);

namespace App\Modules\Invoicing\Application\Contracts;

/** Both calls belong in one transaction. */
interface InvoiceBalances
{
    /** Holds the invoice until the transaction ends. Null when it is unknown or another seller's. */
    public function lock(string $invoiceUuid, int $sellerId): ?InvoiceBalance;

    /** The amount must not exceed the locked balance. */
    public function addPaid(int $invoiceId, int $amountMinor): void;
}
