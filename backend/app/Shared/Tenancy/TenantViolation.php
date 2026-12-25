<?php

declare(strict_types=1);

namespace App\Shared\Tenancy;

use LogicException;

/** A programming error, never a user error: it must surface as a 500, not be handled. */
final class TenantViolation extends LogicException
{
    public static function missingContext(): self
    {
        return new self('Tenant-owned data was accessed without a current tenant.');
    }

    public static function foreignTenant(string $model): self
    {
        return new self("{$model} cannot be created for, or moved to, another tenant.");
    }
}
