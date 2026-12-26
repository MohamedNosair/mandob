<?php

declare(strict_types=1);

namespace App\Modules\Invoicing\Application\Contracts;

interface Debts
{
    /**
     * What each customer owes, the largest overdue amount first. An invoice without installments has no due date, so it is never overdue.
     *
     * @param  int|null  $collectorId  only what this seller collects
     * @return list<CustomerDebt>
     */
    public function byCustomer(string $today, ?int $collectorId): array;
}
