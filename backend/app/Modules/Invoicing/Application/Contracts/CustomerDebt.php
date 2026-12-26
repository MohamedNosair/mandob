<?php

declare(strict_types=1);

namespace App\Modules\Invoicing\Application\Contracts;

final readonly class CustomerDebt
{
    public function __construct(
        public int $customerId,
        public int $invoiceCount,
        public int $balanceMinor,
        public int $overdueMinor,
        public int $dueTodayMinor,
        public ?string $overdueSince,
    ) {}
}
