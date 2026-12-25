<?php

declare(strict_types=1);

namespace App\Shared\Tenancy;

use Closure;

/**
 * The tenant the current request or job is working for.
 * Bound as scoped, so it never leaks from one request or job into the next.
 */
final class TenantContext
{
    private ?int $tenantId = null;

    public function set(int $tenantId): void
    {
        $this->tenantId = $tenantId;
    }

    public function hasTenant(): bool
    {
        return $this->tenantId !== null;
    }

    public function id(): int
    {
        return $this->tenantId ?? throw TenantViolation::missingContext();
    }

    /**
     * @template TResult
     *
     * @param  Closure(): TResult  $callback
     * @return TResult
     */
    public function runAs(int $tenantId, Closure $callback): mixed
    {
        $previousId = $this->tenantId;
        $this->tenantId = $tenantId;

        try {
            return $callback();
        } finally {
            $this->tenantId = $previousId;
        }
    }
}
