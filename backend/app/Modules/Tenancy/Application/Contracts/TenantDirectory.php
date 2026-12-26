<?php

declare(strict_types=1);

namespace App\Modules\Tenancy\Application\Contracts;

interface TenantDirectory
{
    /** Active means neither stopped nor past its subscription. Without a code the answer is the only active tenant, or null when there are several. */
    public function findActiveId(?string $code): ?int;

    /** The company is known, but it was stopped or its subscription ended. Without a code: the only company there is. */
    public function isStopped(?string $code): bool;

    public function exists(int $tenantId): bool;

    /** Serializes per-tenant numbering. Must be called inside a transaction. */
    public function lock(int $tenantId): void;
}
