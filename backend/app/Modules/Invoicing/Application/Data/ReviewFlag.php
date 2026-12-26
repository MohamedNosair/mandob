<?php

declare(strict_types=1);

namespace App\Modules\Invoicing\Application\Data;

use App\Modules\Invoicing\Domain\ReviewReason;

final readonly class ReviewFlag
{
    /** @param list<array<string, int>>|null $details the figures the admin needs to judge it */
    public function __construct(public ReviewReason $reason, public ?array $details = null) {}
}
