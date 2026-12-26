<?php

declare(strict_types=1);

namespace App\Modules\Payments\Application\Contracts;

use RuntimeException;

final class PaymentRejected extends RuntimeException
{
    public function __construct(public readonly string $field, public readonly string $messageKey)
    {
        parent::__construct("Payment rejected: {$messageKey}");
    }
}
