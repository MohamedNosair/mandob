<?php

declare(strict_types=1);

namespace App\Modules\Invoicing\Application\Contracts;

final readonly class IngestedInvoice
{
    /** @param list<string> $reviewReasons */
    public function __construct(
        public int $id,
        public int $customerId,
        public string $invoiceNumber,
        public array $reviewReasons,
        public bool $isDuplicate = false,
    ) {}
}
