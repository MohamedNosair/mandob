<?php

declare(strict_types=1);

namespace App\Modules\Payments\Application\UseCases;

use App\Modules\Payments\Application\Contracts\PaymentCover;
use App\Modules\Payments\Application\Data\Correction;
use App\Modules\Payments\Application\Data\Taken;
use App\Modules\Payments\Application\Ports\PaymentStore;
use App\Modules\Payments\Domain\Excess;
use App\Shared\Exceptions\BusinessRuleException;

/** The money that was taken does not change here, only how much of it is above the debt. */
final readonly class CoverNewDebt implements PaymentCover
{
    public function __construct(private PaymentStore $payments) {}

    public function cover(int $invoiceId, int $debtMinor, int $adminId, string $reason): int
    {
        $before = $this->payments->takenOn($invoiceId);
        $excess = Excess::of(array_map(fn (Taken $taken): int => $taken->amountMinor, $before), $debtMinor);

        if (array_sum($excess) > array_sum(array_column($before, 'excessMinor'))) {
            throw BusinessRuleException::because('items', 'payments.more_than_new_debt');
        }

        $after = array_map(fn (Taken $taken): Taken => new Taken($taken->paymentId, $taken->uuid, $taken->amountMinor, $excess[$taken->paymentId]), $before);
        $this->payments->correct($before, $after, new Correction($adminId, 0, $reason));

        return array_sum(array_column($after, 'amountMinor')) - array_sum($excess);
    }
}
