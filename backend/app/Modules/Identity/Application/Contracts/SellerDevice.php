<?php

declare(strict_types=1);

namespace App\Modules\Identity\Application\Contracts;

use DateTimeImmutable;

final readonly class SellerDevice
{
    public function __construct(
        public int $deviceId,
        public int $sellerId,
        public string $invoicePrefix,
        public bool $isSellerActive,
        public ?DateTimeImmutable $deactivatedAt,
    ) {}

    /** Relies on the device's clock. Without a known moment every invoice counts as issued after it. */
    public function wasDeactivatedBefore(DateTimeImmutable $moment): bool
    {
        return ! $this->isSellerActive && ($this->deactivatedAt === null || $moment >= $this->deactivatedAt);
    }
}
