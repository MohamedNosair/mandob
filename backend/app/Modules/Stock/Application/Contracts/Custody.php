<?php

declare(strict_types=1);

namespace App\Modules\Stock\Application\Contracts;

final readonly class Custody
{
    public function __construct(public int $assignmentId, public int $sellerId, public bool $isClosed) {}
}
