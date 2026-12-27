<?php

declare(strict_types=1);

namespace App\Modules\Tenancy\Application\Contracts;

interface TenantDirectory
{
    /** Active means neither stopped nor past its subscription. */
    public function findActiveId(string $code): ?int;

    /** The company is known, but it was stopped or its subscription ended. */
    public function isStopped(string $code): bool;

    /**
     * @param  list<int>  $tenantIds
     * @return list<int> the active ones
     */
    public function openAmong(array $tenantIds): array;

    public function exists(int $tenantId): bool;

    /** Serializes per-tenant numbering. Must be called inside a transaction. */
    public function lock(int $tenantId): void;
}
