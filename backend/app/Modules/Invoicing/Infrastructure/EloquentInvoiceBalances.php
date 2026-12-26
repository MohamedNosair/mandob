<?php

declare(strict_types=1);

namespace App\Modules\Invoicing\Infrastructure;

use App\Modules\Invoicing\Application\Contracts\InvoiceBalance;
use App\Modules\Invoicing\Application\Contracts\InvoiceBalances;
use App\Modules\Invoicing\Domain\PaymentStatus;
use App\Modules\Invoicing\Infrastructure\Models\Invoice;
use App\Shared\Numbers\Decimal;

final class EloquentInvoiceBalances implements InvoiceBalances
{
    public function lock(string $invoiceUuid, int $sellerId): ?InvoiceBalance
    {
        $invoice = Invoice::query()->where(['uuid' => $invoiceUuid, 'seller_id' => $sellerId])->lockForUpdate()->first();

        return $invoice === null ? null : new InvoiceBalance($invoice->id, Decimal::minor($invoice->balance_due));
    }

    public function addPaid(int $invoiceId, int $amountMinor): void
    {
        $invoice = Invoice::query()->lockForUpdate()->findOrFail($invoiceId);
        $paidMinor = Decimal::minor($invoice->paid_amount) + $amountMinor;

        $invoice->forceFill([
            'paid_amount' => Decimal::money($paidMinor),
            'payment_status' => PaymentStatus::for(Decimal::minor($invoice->total), $paidMinor),
        ])->save();
    }
}
