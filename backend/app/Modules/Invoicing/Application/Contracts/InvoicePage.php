<?php

declare(strict_types=1);

namespace App\Modules\Invoicing\Application\Contracts;

final readonly class InvoicePage
{
    /** @param list<InvoiceSummary> $invoices */
    public function __construct(public array $invoices, public int $page, public int $lastPage, public int $total) {}
}
