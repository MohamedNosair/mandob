<?php

declare(strict_types=1);

namespace App\Modules\Tenancy\Infrastructure\Directory;

use App\Modules\Tenancy\Application\Contracts\TenantDirectory;
use App\Modules\Tenancy\Domain\TenantStatus;
use App\Modules\Tenancy\Infrastructure\Models\Tenant;

final class EloquentTenantDirectory implements TenantDirectory
{
    public function findActiveId(?string $code): ?int
    {
        $ids = Tenant::query()
            ->where('status', TenantStatus::Active)
            ->when($code !== null, fn ($query) => $query->where('slug', $code))
            ->limit(2)
            ->pluck('id');

        return $ids->count() === 1 ? (int) $ids->first() : null;
    }

    public function lock(int $tenantId): void
    {
        Tenant::query()->whereKey($tenantId)->lockForUpdate()->firstOrFail();
    }
}
