<?php

declare(strict_types=1);

namespace App\Modules\Invoicing\Application\Contracts;

/** Every seller's invoices, for the admin. */
interface InvoiceBook
{
    /** Newest first. */
    public function page(InvoiceFilter $filter, int $page): InvoicePage;

    /**
     * Newest first.
     *
     * @return list<InvoiceSummary>
     */
    public function latest(InvoiceFilter $filter, int $limit): array;

    /** @return array<string, array{count: int, total_minor: int, balance_minor: int}> by payment type */
    public function totals(InvoiceFilter $filter): array;

    /** Fails as "not found" for an unknown uuid. */
    public function get(string $uuid): InvoiceDetails;
}
