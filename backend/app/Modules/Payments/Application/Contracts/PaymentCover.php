<?php

declare(strict_types=1);

namespace App\Modules\Payments\Application\Contracts;

use App\Shared\Exceptions\BusinessRuleException;

interface PaymentCover
{
    /**
     * Spreads the money collected on an invoice over its new debt. Belongs in the transaction that holds the invoice.
     *
     * @return int the part of the debt that is covered
     *
     * @throws BusinessRuleException when more was collected than the new debt
     */
    public function cover(int $invoiceId, int $debtMinor, int $adminId, string $reason): int;
}
