<?php

declare(strict_types=1);

namespace App\Modules\Invoicing\Infrastructure;

use App\Modules\Invoicing\Application\Contracts\InvoiceBalance;
use App\Modules\Invoicing\Application\Contracts\InvoiceBalances;
use App\Modules\Invoicing\Domain\PaymentStatus;
use App\Modules\Invoicing\Domain\ReviewReason;
use App\Modules\Invoicing\Infrastructure\Models\Invoice;
use App\Shared\Numbers\Decimal;

final class EloquentInvoiceBalances implements InvoiceBalances
{
    public function lock(string $invoiceUuid): ?InvoiceBalance
    {
        return $this->describe($this->locked($invoiceUuid));
    }

    public function lockFor(string $invoiceUuid, int $sellerId): ?InvoiceBalance
    {
        $invoice = $this->locked($invoiceUuid);

        return $invoice !== null && $this->hasCollected($invoice, $sellerId) ? $this->describe($invoice) : null;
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

    public function flagOverpaid(int $invoiceId, int $excessMinor): void
    {
        $flag = Invoice::query()->findOrFail($invoiceId)->reviewFlags()->firstOrNew(['reason' => ReviewReason::Overpaid->value], ['created_at' => now()]);
        // One flag per reason: a second excess is added to it and asks for a review again.
        $flag->forceFill(['details' => [...($flag->details ?? []), ['excess_minor' => $excessMinor]], 'reviewed_at' => null, 'reviewed_by' => null])->save();
    }

    private function locked(string $invoiceUuid): ?Invoice
    {
        return Invoice::query()->where('uuid', $invoiceUuid)->lockForUpdate()->first();
    }

    private function hasCollected(Invoice $invoice, int $sellerId): bool
    {
        return in_array($sellerId, [$invoice->seller_id, $invoice->collector_id], true)
            || $invoice->transfers()->where('from_id', $sellerId)->exists();
    }

    private function describe(?Invoice $invoice): ?InvoiceBalance
    {
        return $invoice === null ? null : new InvoiceBalance($invoice->id, Decimal::minor($invoice->balance_due));
    }
}
