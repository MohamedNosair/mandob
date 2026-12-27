<?php

declare(strict_types=1);

namespace App\Modules\Tenancy\Infrastructure\Directory;

use App\Modules\Tenancy\Application\Contracts\TenantDirectory;
use App\Modules\Tenancy\Infrastructure\Models\Tenant;
use App\Shared\Time\BusinessDay;

final readonly class EloquentTenantDirectory implements TenantDirectory
{
    public function __construct(private BusinessDay $day) {}

    public function findActiveId(string $code): ?int
    {
        return Tenant::query()->open($this->day->today())->where('slug', $code)->first()?->id;
    }

    public function isStopped(string $code): bool
    {
        return Tenant::query()->where('slug', $code)->exists() && $this->findActiveId($code) === null;
    }

    public function openAmong(array $tenantIds): array
    {
        return array_values(Tenant::query()->open($this->day->today())->whereKey($tenantIds)->get()->map(fn (Tenant $tenant): int => $tenant->id)->all());
    }

    public function exists(int $tenantId): bool
    {
        return Tenant::query()->whereKey($tenantId)->exists();
    }

    public function lock(int $tenantId): void
    {
        Tenant::query()->whereKey($tenantId)->lockForUpdate()->firstOrFail();
    }
}
