<?php

declare(strict_types=1);

namespace App\Modules\Payments\Infrastructure;

use App\Modules\Payments\Application\Contracts\Collections;
use App\Modules\Payments\Application\Data\Collection;
use App\Modules\Payments\Application\Ports\PaymentStore;
use App\Modules\Payments\Infrastructure\Models\Payment;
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

    public function collectedBy(int $userId): int
    {
        return Decimal::minor((string) Payment::query()->where('collected_by', $userId)->sum('amount'));
    }

    public function onInvoice(int $invoiceId): array
    {
        return array_values(Payment::query()->where('invoice_id', $invoiceId)->orderBy('collected_at')->orderBy('id')->get()
            ->map(fn (Payment $payment): array => [
                'amount_minor' => Decimal::minor($payment->amount),
                'excess_minor' => Decimal::minor($payment->excess_amount),
                'collected_by' => $payment->collected_by,
                'collected_at' => $payment->collected_at->format(DATE_ATOM),
            ])
            ->all());
    }
}
