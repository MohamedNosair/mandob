<?php

declare(strict_types=1);

namespace App\Modules\Invoicing\Application\Contracts;

use DateTimeImmutable;

interface SellerInvoices
{
    /** Null when there is no such invoice or it is another seller's. */
    public function idOf(string $invoiceUuid, int $sellerId): ?int;

    /**
     * What the seller still has to collect, by business date.
     *
     * @return list<array{uuid: string, device_number: string, customer_id: int, business_date: string, total_minor: int, paid_minor: int, installments: list<array{due_date: string, amount_minor: int}>}>
     */
    public function unpaid(int $sellerId): array;

    /**
     * The seller's latest sales from all phones, newest first.
     *
     * @return list<array{uuid: string, device_number: string, customer_id: int, business_date: string, issued_at: string, payment_type: string, total_minor: int, paid_minor: int}> paid_minor is what was taken at the sale
     */
    public function latest(int $sellerId, int $limit): array;

    /**
     * All the money each seller ever took at the moment of a sale: cash invoices and down payments.
     *
     * @param  list<int>  $sellerIds
     * @return array<int, int> by seller id; one who took nothing may be left out
     */
    public function takenAtSale(array $sellerIds): array;

    /**
     * The same per payment type, from invoices that reached the server after a moment of each seller's own.
     *
     * @param  array<int, DateTimeImmutable|null>  $after  by seller id; null counts everything
     * @return array<int, array<string, int>> by seller id, then by payment type
     */
    public function takenAtSaleAfter(array $after): array;
}
