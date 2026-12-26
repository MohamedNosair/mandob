<?php

declare(strict_types=1);

namespace App\Modules\Payments\Application\Contracts;

interface Collections
{
    /**
     * All the money each person ever took on earlier invoices, any excess included, corrections counted.
     *
     * @param  list<int>  $userIds
     * @return array<int, int> by user id; one who took nothing may be left out
     */
    public function collectedBy(array $userIds): array;

    /**
     * Amounts are after corrections.
     *
     * @return list<array{uuid: string, amount_minor: int, excess_minor: int, collected_by: int, collected_at: string, corrections: list<array{change_minor: int, reason: string, corrected_by: int, corrected_at: string}>}> oldest first
     */
    public function onInvoice(int $invoiceId): array;
}
