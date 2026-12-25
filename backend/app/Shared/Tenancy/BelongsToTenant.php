<?php

declare(strict_types=1);

namespace App\Shared\Tenancy;

use Illuminate\Database\Eloquent\Model;

/**
 * Filters every query by the current tenant and fills tenant_id on create.
 *
 * @phpstan-require-extends Model
 */
trait BelongsToTenant
{
    public static function bootBelongsToTenant(): void
    {
        static::addGlobalScope(new TenantScope);

        static::creating(static function (Model $model): void {
            $context = app(TenantContext::class);
            $explicitId = $model->getAttributes()['tenant_id'] ?? null;

            if ($explicitId === null) {
                $model->setAttribute('tenant_id', $context->id());

                return;
            }

            if ($context->hasTenant() && (int) $explicitId !== $context->id()) {
                throw TenantViolation::foreignTenant($model::class);
            }
        });

        static::updating(static function (Model $model): void {
            if ($model->isDirty('tenant_id')) {
                throw TenantViolation::foreignTenant($model::class);
            }
        });
    }
}
