<?php

declare(strict_types=1);

namespace App\Modules\Payments\Application\UseCases;

use App\Modules\Identity\Application\Contracts\SellerDevice;
use App\Modules\Invoicing\Application\Contracts\InvoiceBalances;
use App\Modules\Payments\Application\Contracts\PaymentIntake;
use App\Modules\Payments\Application\Contracts\PaymentRejected;
use App\Modules\Payments\Application\Contracts\SubmittedPayment;
use App\Modules\Payments\Application\Data\Collection;
use App\Modules\Payments\Application\Ports\PaymentStore;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

final readonly class RecordPayment implements PaymentIntake
{
    private const int DEADLOCK_ATTEMPTS = 3;

    public function __construct(private InvoiceBalances $invoices, private PaymentStore $payments) {}

    public function record(SellerDevice $device, SubmittedPayment $payment): bool
    {
        try {
            return DB::transaction(fn (): bool => $this->store($device, $payment), self::DEADLOCK_ATTEMPTS);
        } catch (UniqueConstraintViolationException) {
            throw new PaymentRejected('uuid', 'payments.already_used');
        }
    }

    private function store(SellerDevice $device, SubmittedPayment $payment): bool
    {
        // The locked invoice makes payments on it take turns, so a repeated one always finds the first.
        $invoice = $this->invoices->lockFor($payment->invoiceUuid, $device->sellerId)
            ?? throw new PaymentRejected('invoice_uuid', 'payments.invoice');

        if ($this->payments->has($payment->uuid, $invoice->id)) {
            return false;
        }

        // The money is already in the seller's hand. Refusing it would hide it, so the part above the debt is marked.
        $applied = min($payment->amountMinor, $invoice->balanceMinor);
        $excess = $payment->amountMinor - $applied;
        $this->payments->add(new Collection($payment->uuid, $invoice->id, $device->sellerId, $device->deviceId, $payment->amountMinor, $excess, $payment->businessDate, $payment->collectedAt));
        $this->invoices->addPaid($invoice->id, $applied);

        if ($excess > 0) {
            $this->invoices->flagOverpaid($invoice->id, $excess);
        }

        return true;
    }
}
