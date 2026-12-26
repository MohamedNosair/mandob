<?php

declare(strict_types=1);

namespace App\Modules\Payments\Application\Data;

final readonly class Correction
{
    public function __construct(public int $adminId, public int $amountMinor, public string $reason) {}
}
