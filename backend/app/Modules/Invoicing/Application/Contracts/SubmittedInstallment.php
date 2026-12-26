<?php

declare(strict_types=1);

namespace App\Modules\Invoicing\Application\Contracts;

final readonly class SubmittedInstallment
{
    public function __construct(
        public string $uuid,
        public int $sequence,
        public string $dueDate,
        public int $amountMinor,
    ) {}
}
