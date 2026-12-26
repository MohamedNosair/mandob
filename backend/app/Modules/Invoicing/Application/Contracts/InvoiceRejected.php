<?php

declare(strict_types=1);

namespace App\Modules\Invoicing\Application\Contracts;

use RuntimeException;

/** The data is wrong or not the seller's. A sale that only breaks a business rule is flagged instead. */
final class InvoiceRejected extends RuntimeException
{
    /** @param non-empty-array<string, string> $messageKeys translation keys by field */
    public function __construct(public readonly array $messageKeys)
    {
        parent::__construct('Invoice rejected: '.implode(', ', $messageKeys));
    }
}
