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
     * @param  list<array{corrected_by: int, corrected_at: string, reason: string, before: array{customer_id: int, customer_name: string, payment_type: string, total_minor: int, paid_minor: int, items: list<array{product_id: int, product_name: string, quantity_milli: int, unit_price_minor: int}>, installments: list<array{due_date: string, amount_minor: int}>}}>  $corrections  by admins, oldest first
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
        public ?DateTimeImmutable $correctedAt,
        public array $corrections,
    ) {}
}
