<?php

declare(strict_types=1);

namespace App\Modules\Payments\Application\UseCases;

use App\Modules\Invoicing\Application\Contracts\InvoiceBalances;
use App\Modules\Payments\Application\Data\Correction;
use App\Modules\Payments\Application\Data\Taken;
use App\Modules\Payments\Application\Ports\PaymentStore;
use App\Modules\Payments\Domain\Excess;
use App\Shared\Exceptions\BusinessRuleException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;

/**
 * An admin sets what was really taken. Zero means nothing was. The payment stays as it was recorded and the difference is
 * stored next to it, so the debt and the collector's cash follow without any figure being rewritten.
 */
final readonly class CorrectCollection
{
    private const int DEADLOCK_ATTEMPTS = 3;

    public function __construct(private InvoiceBalances $invoices, private PaymentStore $payments) {}

    /** @param int $wasMinor the amount the admin was shown */
    public function handle(string $invoiceUuid, string $paymentUuid, int $wasMinor, Correction $correction): void
    {
        DB::transaction(function () use ($invoiceUuid, $paymentUuid, $wasMinor, $correction): void {
            $invoice = $this->invoices->lock($invoiceUuid) ?? throw new ModelNotFoundException;
            $before = $this->payments->takenOn($invoice->id);
            $target = array_find($before, fn (Taken $taken): bool => $taken->uuid === $paymentUuid) ?? throw new ModelNotFoundException;

            // A repeated click ends here too: the first one already changed the amount.
            if ($target->amountMinor !== $wasMinor) {
                throw BusinessRuleException::because('amount_minor', 'payments.changed');
            }

            $after = $this->recount($before, $target, $correction->amountMinor, $invoice->balanceMinor);
            $this->payments->correct($before, $after, $correction);
            $this->invoices->addPaid($invoice->id, $this->applied($after) - $this->applied($before));
        }, self::DEADLOCK_ATTEMPTS);
    }

    /**
     * Money above the debt on one payment may cover what a correction of another one opens again, so all are recounted.
     *
     * @param  array<int, Taken>  $before
     * @return array<int, Taken>
     */
    private function recount(array $before, Taken $target, int $amountMinor, int $balanceMinor): array
    {
        $amounts = array_replace(
            array_map(fn (Taken $taken): int => $taken->amountMinor, $before),
            [$target->paymentId => $amountMinor],
        );
        $excess = Excess::of($amounts, $balanceMinor + $this->applied($before));

        if (array_sum($excess) > array_sum(array_column($before, 'excessMinor'))) {
            throw BusinessRuleException::because('amount_minor', 'payments.more_than_due');
        }

        return array_map(fn (Taken $taken): Taken => new Taken($taken->paymentId, $taken->uuid, $amounts[$taken->paymentId], $excess[$taken->paymentId]), $before);
    }

    /** @param array<int, Taken> $payments */
    private function applied(array $payments): int
    {
        return array_sum(array_map(fn (Taken $taken): int => $taken->amountMinor - $taken->excessMinor, $payments));
    }
}
