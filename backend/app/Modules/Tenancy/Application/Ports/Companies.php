<?php

declare(strict_types=1);

namespace App\Modules\Tenancy\Application\Ports;

interface Companies
{
    /** Fails when the code is taken. */
    public function add(string $name, string $code, string $endsOn): int;

    /** Holds the company until the transaction ends. Its last paid day, or null when it has none. */
    public function lockEnd(int $companyId): ?string;

    public function renew(int $companyId, string $endsOn, int $amountMinor, int $recordedBy): void;

    public function setActive(int $companyId, bool $isActive): void;
}
