<?php

declare(strict_types=1);

namespace App\Modules\Stock\Application\Contracts;

/** What a seller holds, as far as the server knows. Sales still waiting on the device are not in it. */
final readonly class CustodyBalance
{
    /** @param list<array{product_id: int, assigned_milli: int, balance_milli: int}> $lines */
    public function __construct(public int $assignmentId, public string $businessDate, public array $lines) {}
}
