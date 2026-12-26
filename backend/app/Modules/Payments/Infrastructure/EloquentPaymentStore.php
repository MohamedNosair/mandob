<?php

declare(strict_types=1);

namespace App\Modules\Payments\Infrastructure;

use App\Modules\Identity\Application\Contracts\SellerDevice;
use App\Modules\Payments\Application\Contracts\SubmittedPayment;
use App\Modules\Payments\Application\Ports\PaymentStore;
use App\Modules\Payments\Infrastructure\Models\Payment;
use App\Shared\Numbers\Decimal;

final class EloquentPaymentStore implements PaymentStore
{
    public function has(string $uuid, int $invoiceId): bool
    {
        return Payment::query()->where(['uuid' => $uuid, 'invoice_id' => $invoiceId])->exists();
    }

    public function add(SubmittedPayment $payment, SellerDevice $device, int $invoiceId, int $excessMinor): void
    {
        Payment::query()->create([
            'uuid' => $payment->uuid,
            'invoice_id' => $invoiceId,
            'seller_id' => $device->sellerId,
            'device_id' => $device->deviceId,
            'amount' => Decimal::money($payment->amountMinor),
            'excess_amount' => Decimal::money($excessMinor),
            'business_date' => $payment->businessDate,
            'collected_at' => $payment->collectedAt,
            'received_at' => now(),
        ]);
    }
}
