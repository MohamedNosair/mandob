<?php

declare(strict_types=1);

namespace App\Modules\Sync\Application\Data;

use App\Modules\Payments\Application\Contracts\SubmittedPayment;

/** One payment of a batch: readable, or carrying the reasons it is not. */
final readonly class PaymentEntry
{
    /** @param array<string, list<string>> $errors */
    public function __construct(
        public ?string $uuid,
        public ?SubmittedPayment $payment,
        public array $errors = [],
    ) {}
}
