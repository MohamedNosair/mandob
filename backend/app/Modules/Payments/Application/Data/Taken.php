<?php

declare(strict_types=1);

namespace App\Modules\Payments\Application\Data;

/** A stored payment as it stands after its corrections. */
final readonly class Taken
{
    public function __construct(public int $paymentId, public string $uuid, public int $amountMinor, public int $excessMinor) {}
}
