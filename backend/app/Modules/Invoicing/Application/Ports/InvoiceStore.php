<?php

declare(strict_types=1);

namespace App\Modules\Invoicing\Application\Ports;

use App\Modules\Customers\Application\Contracts\CustomerRef;
use App\Modules\Invoicing\Application\Contracts\IngestedInvoice;
use App\Modules\Invoicing\Application\Data\NewInvoice;
use App\Modules\Invoicing\Application\Data\ReviewFlag;

interface InvoiceStore
{
    /** The seller's own stored invoice, reported as a duplicate. */
    public function findDuplicate(string $uuid, int $sellerId): ?IngestedInvoice;

    /** @return int the new invoice's id */
    public function add(NewInvoice $invoice, CustomerRef $customer): int;

    /** @param list<ReviewFlag> $flags */
    public function flag(int $invoiceId, array $flags): IngestedInvoice;

    /** Moves every invoice of one customer to another. */
    public function changeCustomer(int $fromId, int $toId): void;
}
