<?php

declare(strict_types=1);

namespace App\Modules\Tenancy\Infrastructure\Directory;

use App\Modules\Tenancy\Application\Contracts\TenantDirectory;
use App\Modules\Tenancy\Infrastructure\Models\Tenant;
use App\Shared\Time\BusinessDay;

final readonly class EloquentTenantDirectory implements TenantDirectory
{
    public function __construct(private BusinessDay $day) {}

    public function findActiveId(?string $code): ?int
    {
        $ids = Tenant::query()
            ->open($this->day->today())
            ->when($code !== null, fn ($query) => $query->where('slug', $code))
            ->limit(2)
            ->pluck('id');

        return $ids->count() === 1 ? (int) $ids->first() : null;
    }

    public function isStopped(?string $code): bool
    {
        $ids = Tenant::query()->when($code !== null, fn ($query) => $query->where('slug', $code))->limit(2)->pluck('id');

        return $ids->count() === 1 && $this->findActiveId($code) === null;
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
