<?php

declare(strict_types=1);

namespace App\Modules\Invoicing\Application\Contracts;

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

    /** All the money the seller ever took at the moment of a sale: cash invoices and down payments. */
    public function takenAtSale(int $sellerId): int;
}
