<?php

declare(strict_types=1);

namespace App\Modules\Invoicing\Application\Contracts;

interface SellerInvoices
{
    /** Null when there is no such invoice or it is another seller's. */
    public function idOf(string $invoiceUuid, int $sellerId): ?int;
}
