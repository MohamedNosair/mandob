<?php

declare(strict_types=1);

namespace App\Modules\Invoicing\Application\Contracts;

use DateTimeImmutable;

final readonly class InvoiceDetails
{
    /**
     * @param  list<array{product_id: int, product_name: string, quantity_milli: int, unit_price_minor: int, line_total_minor: int}>  $items
     * @param  list<array{due_date: string, amount_minor: int, remaining_minor: int}>  $installments
     * @param  list<array{reason: string, details: list<array<string, int>>|null, reviewed_at: string|null, reviewed_by: int|null}>  $flags
     * @param  list<array{from_id: int, to_id: int, moved_by: int, moved_at: string}>  $transfers
     */
    public function __construct(
        public InvoiceSummary $summary,
        public int $collectorId,
        public DateTimeImmutable $issuedAt,
        public DateTimeImmutable $receivedAt,
        public int $paidAtSaleMinor,
        public array $items,
        public array $installments,
        public array $flags,
        public array $transfers,
    ) {}
}
