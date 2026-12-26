<?php

declare(strict_types=1);

namespace App\Modules\Payments\Domain;

final class Excess
{
    /**
     * The part of each payment above the debt. Payments cover the debt in the order the server received them.
     *
     * @param  array<int, int>  $amounts  by payment, oldest first
     * @return array<int, int>
     */
    public static function of(array $amounts, int $debtMinor): array
    {
        return array_map(function (int $amount) use (&$debtMinor): int {
            $applied = min($amount, $debtMinor);
            $debtMinor -= $applied;

            return $amount - $applied;
        }, $amounts);
    }
}
