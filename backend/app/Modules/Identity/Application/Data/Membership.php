<?php

declare(strict_types=1);

namespace App\Modules\Identity\Application\Data;

/** An account and the company it belongs to. */
final readonly class Membership
{
    public function __construct(public int $companyId, public Account $account) {}
}
