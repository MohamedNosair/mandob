<?php

declare(strict_types=1);

namespace App\Modules\Invoicing\Application\Contracts;

/** These calls belong in one transaction. */
interface InvoiceBalances
{
    /** Holds the invoice until the transaction ends. Null when it is unknown. */
    public function lock(string $invoiceUuid): ?InvoiceBalance;

    /**
     * The same, for a seller. Null too when the seller never had to collect it. A seller whose invoices were moved away
     * may still hand in money taken before the phone knew.
     */
    public function lockFor(string $invoiceUuid, int $sellerId): ?InvoiceBalance;

    /** The amount must not exceed the locked balance. It is negative when a correction gives some of it back. */
    public function addPaid(int $invoiceId, int $amountMinor): void;

    /** Asks the admin to look at money taken above the debt. */
    public function flagOverpaid(int $invoiceId, int $excessMinor): void;
}
