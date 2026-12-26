<?php

declare(strict_types=1);

namespace App\Modules\Invoicing\Application\Data;

use App\Modules\Invoicing\Application\Contracts\SubmittedItem;
use App\Modules\Invoicing\Domain\PaymentType;

/** What an admin says an invoice should have been. */
final readonly class InvoiceChange
{
    /**
     * @param  list<SubmittedItem>  $items
     * @param  list<array{due_date: string, amount_minor: int}>  $installments  oldest first
     * @param  int  $seenCorrections  how many corrections the invoice had when the admin opened it
     */
    public function __construct(
        public int $adminId,
        public string $reason,
        public int $seenCorrections,
        public int $customerId,
        public PaymentType $paymentType,
        public int $downPaymentMinor,
        public array $items,
        public array $installments,
    ) {}

    public function totalMinor(): int
    {
        return array_sum(array_column($this->items, 'lineTotalMinor'));
    }

    public function paidAtSaleMinor(): int
    {
        return match ($this->paymentType) {
            PaymentType::Cash => $this->totalMinor(),
            PaymentType::Installments => $this->downPaymentMinor,
            PaymentType::Deferred => 0,
        };
    }
}
