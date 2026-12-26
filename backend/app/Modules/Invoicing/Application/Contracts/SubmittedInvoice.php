<?php

declare(strict_types=1);

namespace App\Modules\Invoicing\Application\Contracts;

use App\Modules\Customers\Application\Contracts\NewCustomer;
use App\Modules\Geo\Application\Contracts\LocationFix;
use DateTimeImmutable;

/** An invoice as the device saved it. Its shape is already validated; its rules are not. */
final readonly class SubmittedInvoice
{
    /**
     * @param  non-empty-list<SubmittedItem>  $items
     * @param  list<SubmittedInstallment>  $installments
     * @param  array<string, mixed>  $payload  as it arrived, to compare with what was refused before
     */
    public function __construct(
        public string $uuid,
        public string $deviceNumber,
        public int|NewCustomer $customer,
        public int $assignmentId,
        public string $businessDate,
        public DateTimeImmutable $issuedAt,
        public string $paymentType,
        public int $totalMinor,
        public int $paidMinor,
        public array $items,
        public array $installments,
        public LocationFix $location,
        public ?DateTimeImmutable $correctedAt,
        public array $payload,
    ) {}
}
