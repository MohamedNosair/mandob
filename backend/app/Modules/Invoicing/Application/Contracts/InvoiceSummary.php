<?php

declare(strict_types=1);

namespace App\Modules\Invoicing\Application\Contracts;

use App\Modules\Invoicing\Domain\PaymentType;

final readonly class InvoiceSummary
{
    /** @param list<string> $reviewReasons what the admin has not reviewed yet */
    public function __construct(
        public int $id,
        public string $uuid,
        public string $invoiceNumber,
        public string $deviceNumber,
        public int $sellerId,
        public int $customerId,
        public int $areaId,
        public string $businessDate,
        public string $paymentType,
        public string $paymentStatus,
        public int $totalMinor,
        public int $balanceMinor,
        public array $reviewReasons,
    ) {}

    /** A cash sale is settled on the spot; the others leave a debt that needs proof (ADR 0004 #8). */
    public function needsPhotos(): bool
    {
        return $this->paymentType !== PaymentType::Cash->value;
    }
}
