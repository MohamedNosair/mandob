<?php

declare(strict_types=1);

namespace App\Modules\Tenancy\Application\Contracts;

interface TenantDirectory
{
    /** Without a code the answer is the only active tenant, or null when there are several. */
    public function findActiveId(?string $code): ?int;

    /** Serializes per-tenant numbering. Must be called inside a transaction. */
    public function lock(int $tenantId): void;
}
