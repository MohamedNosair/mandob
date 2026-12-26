<?php

declare(strict_types=1);

namespace App\Modules\Tenancy\Infrastructure\Directory;

use App\Modules\Tenancy\Application\Ports\Companies;
use App\Modules\Tenancy\Domain\TenantStatus;
use App\Modules\Tenancy\Infrastructure\Models\SubscriptionRenewal;
use App\Modules\Tenancy\Infrastructure\Models\Tenant;
use App\Shared\Exceptions\BusinessRuleException;
use App\Shared\Numbers\Decimal;
use App\Shared\Tenancy\TenantContext;

final readonly class EloquentCompanies implements Companies
{
    public function __construct(private TenantContext $context) {}

    public function add(string $name, string $code, string $endsOn): int
    {
        $company = new Tenant(['name' => $name, 'slug' => $code])->forceFill(['subscription_ends_on' => $endsOn]);
        BusinessRuleException::whenTaken(fn (): bool => $company->save(), 'code', 'tenancy.code_taken');

        return $company->id;
    }

    public function lockEnd(int $companyId): ?string
    {
        return Tenant::query()->lockForUpdate()->findOrFail($companyId)->subscription_ends_on;
    }

    public function renew(int $companyId, string $endsOn, int $amountMinor, int $recordedBy): void
    {
        $company = Tenant::query()->findOrFail($companyId);

        $this->context->runAs($companyId, fn () => SubscriptionRenewal::query()->create([
            'amount' => Decimal::money($amountMinor),
            'previous_ends_on' => $company->subscription_ends_on,
            'ends_on' => $endsOn,
            'recorded_by' => $recordedBy,
        ]));
        $company->forceFill(['subscription_ends_on' => $endsOn])->save();
    }

    public function setActive(int $companyId, bool $isActive): void
    {
        Tenant::query()->findOrFail($companyId)->forceFill(['status' => $isActive ? TenantStatus::Active : TenantStatus::Suspended])->save();
    }
}
