<?php

declare(strict_types=1);

namespace App\Modules\Payments\Infrastructure;

use App\Modules\Payments\Application\Contracts\Collections;
use App\Modules\Payments\Application\Data\Collection;
use App\Modules\Payments\Application\Data\Correction;
use App\Modules\Payments\Application\Data\Taken;
use App\Modules\Payments\Application\Ports\PaymentStore;
use App\Modules\Payments\Infrastructure\Models\Payment;
use App\Modules\Payments\Infrastructure\Models\PaymentCorrection;
use App\Shared\Numbers\Decimal;

final class EloquentPaymentStore implements Collections, PaymentStore
{
    public function has(string $uuid, int $invoiceId): bool
    {
        return Payment::query()->where(['uuid' => $uuid, 'invoice_id' => $invoiceId])->exists();
    }

    public function add(Collection $collection): void
    {
        Payment::query()->create([
            'uuid' => $collection->uuid,
            'invoice_id' => $collection->invoiceId,
            'collected_by' => $collection->collectedBy,
            'device_id' => $collection->deviceId,
            'amount' => Decimal::money($collection->amountMinor),
            'excess_amount' => Decimal::money($collection->excessMinor),
            'business_date' => $collection->businessDate,
            'collected_at' => $collection->collectedAt,
            'received_at' => now(),
        ]);
    }

    public function takenOn(int $invoiceId): array
    {
        return Payment::query()->where('invoice_id', $invoiceId)->with('corrections')->orderBy('id')->get()
            ->mapWithKeys(fn (Payment $payment): array => [$payment->id => $this->taken($payment)])
            ->all();
    }

    public function correct(array $before, array $after, Correction $correction): void
    {
        foreach ($after as $id => $taken) {
            if ($taken == $before[$id]) {
                continue;
            }

            PaymentCorrection::query()->create([
                'payment_id' => $id,
                'amount_change' => Decimal::money($taken->amountMinor - $before[$id]->amountMinor),
                'excess_change' => Decimal::money($taken->excessMinor - $before[$id]->excessMinor),
                'reason' => $correction->reason,
                'corrected_by' => $correction->adminId,
            ]);
        }
    }

    public function latestOf(int $sellerId, int $limit): array
    {
        $payments = Payment::query()->where('collected_by', $sellerId)->whereNotNull('device_id')->with('corrections')
            ->orderByDesc('collected_at')->orderByDesc('id')->limit($limit)->get();

        return array_values($payments->map(fn (Payment $payment): array => [
            'uuid' => $payment->uuid,
            'business_date' => $payment->business_date,
            'amount_minor' => $this->taken($payment)->amountMinor,
        ])->all());
    }

    public function collectedBy(array $userIds): array
    {
        // Without a device the money was taken in the office, so nobody has to hand it over.
        $payments = Payment::query()->whereIn('collected_by', $userIds)->whereNotNull('device_id')->groupBy('collected_by')
            ->selectRaw('collected_by, SUM(amount) AS taken')
            ->toBase()->pluck('taken', 'collected_by');
        $corrections = PaymentCorrection::query()->join('payments', 'payments.id', '=', 'payment_corrections.payment_id')
            ->whereIn('payments.collected_by', $userIds)->whereNotNull('payments.device_id')->groupBy('payments.collected_by')
            ->selectRaw('payments.collected_by, SUM(payment_corrections.amount_change) AS changed')
            ->toBase()->pluck('changed', 'collected_by');

        return $payments
            ->map(fn (mixed $sum, int $userId): int => Decimal::minor((string) $sum) + Decimal::minor((string) ($corrections[$userId] ?? '0')))
            ->all();
    }

    public function onInvoice(int $invoiceId): array
    {
        return array_values(Payment::query()->where('invoice_id', $invoiceId)->with('corrections')->orderBy('collected_at')->orderBy('id')->get()
            ->map(fn (Payment $payment): array => $this->describe($payment, $this->taken($payment)))
            ->all());
    }

    /** @return array{uuid: string, amount_minor: int, excess_minor: int, collected_by: int, collected_at: string, corrections: list<array{change_minor: int, reason: string, corrected_by: int, corrected_at: string}>} */
    private function describe(Payment $payment, Taken $taken): array
    {
        return [
            'uuid' => $taken->uuid,
            'amount_minor' => $taken->amountMinor,
            'excess_minor' => $taken->excessMinor,
            'collected_by' => $payment->collected_by,
            'collected_at' => $payment->collected_at->format(DATE_ATOM),
            // A change of the excess alone belongs to the correction of another payment, which is shown there.
            'corrections' => array_values($payment->corrections->sortBy('id')
                ->map(fn (PaymentCorrection $correction): array => [
                    'change_minor' => Decimal::minor($correction->amount_change),
                    'reason' => $correction->reason,
                    'corrected_by' => $correction->corrected_by,
                    'corrected_at' => $correction->created_at->format(DATE_ATOM),
                ])
                ->filter(fn (array $correction): bool => $correction['change_minor'] !== 0)
                ->all()),
        ];
    }

    private function taken(Payment $payment): Taken
    {
        $change = fn (string $column): int => $payment->corrections->sum(fn (PaymentCorrection $correction): int => Decimal::minor($correction->getAttribute($column)));

        return new Taken($payment->id, $payment->uuid, Decimal::minor($payment->amount) + $change('amount_change'), Decimal::minor($payment->excess_amount) + $change('excess_change'));
    }
}
