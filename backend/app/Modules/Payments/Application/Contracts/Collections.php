<?php

declare(strict_types=1);

namespace App\Modules\Payments\Application\Contracts;

interface Collections
{
    /** All the money this person ever took on earlier invoices, any excess included, corrections counted. */
    public function collectedBy(int $userId): int;

    /**
     * Amounts are after corrections.
     *
     * @return list<array{uuid: string, amount_minor: int, excess_minor: int, collected_by: int, collected_at: string, corrections: list<array{change_minor: int, reason: string, corrected_by: int, corrected_at: string}>}> oldest first
     */
    public function onInvoice(int $invoiceId): array;
}
