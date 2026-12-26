<?php

declare(strict_types=1);

namespace App\Modules\Invoicing\Application\Ports;

use App\Modules\Customers\Application\Contracts\CustomerRef;
use App\Modules\Invoicing\Application\Data\InvoiceChange;
use App\Modules\Invoicing\Application\Data\StoredInvoice;

interface InvoiceEditor
{
    /**
     * Neither ever changes, so they can be read before anything is locked. Fails as "not found" for an unknown uuid.
     *
     * @return array{assignment_id: int, seller_id: int}
     */
    public function custodyOf(string $uuid): array;

    /** Holds the invoice until the transaction ends. */
    public function lock(string $uuid): StoredInvoice;

    /**
     * Keeps what the invoice was, then writes what it should have been.
     *
     * @param  int  $collectedMinor  what later payments cover of the new debt
     */
    public function change(StoredInvoice $before, InvoiceChange $change, CustomerRef $customer, int $collectedMinor): void;
}
