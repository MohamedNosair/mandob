<?php

declare(strict_types=1);

namespace App\Modules\Invoicing\Domain;

/** What is still owed on each installment. Money paid after the sale covers the oldest installments first (ADR 0008). */
final class InstallmentPlan
{
    /**
     * @param  list<int>  $amountsMinor  oldest first
     * @return list<int> the part of each that is still owed
     */
    public static function remaining(array $amountsMinor, int $collectedMinor): array
    {
        $remaining = [];

        foreach ($amountsMinor as $amount) {
            $covered = min($amount, $collectedMinor);
            $collectedMinor -= $covered;
            $remaining[] = $amount - $covered;
        }

        return $remaining;
    }
}
