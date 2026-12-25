<?php

declare(strict_types=1);

namespace App\Modules\Identity\Application\UseCases;

use App\Modules\Identity\Application\Data\LoginAttempt;
use App\Modules\Identity\Application\Data\LoginResult;
use App\Modules\Identity\Application\Ports\Accounts;
use App\Modules\Identity\Application\Ports\Devices;
use App\Modules\Tenancy\Application\Contracts\TenantDirectory;
use App\Shared\Exceptions\BusinessRuleException;
use App\Shared\Tenancy\TenantContext;

final readonly class LogIn
{
    public function __construct(
        private TenantDirectory $tenants,
        private TenantContext $context,
        private Accounts $accounts,
        private Devices $devices,
    ) {}

    public function handle(LoginAttempt $attempt): LoginResult
    {
        $tenantId = $this->tenants->findActiveId($attempt->tenantCode)
            ?? throw BusinessRuleException::because('tenant_code', 'identity.tenant_code');

        return $this->context->runAs($tenantId, fn (): LoginResult => $this->logInToTenant($attempt));
    }

    private function logInToTenant(LoginAttempt $attempt): LoginResult
    {
        $account = $this->accounts->verify($attempt->phone, $attempt->password)
            ?? throw BusinessRuleException::because('phone', 'identity.credentials');

        if (! $account->isActive) {
            throw BusinessRuleException::because('phone', 'identity.inactive');
        }

        $access = $this->devices->grantAccess($account->id, $attempt->deviceUuid, $attempt->appVersion)
            ?? throw BusinessRuleException::because('device_uuid', 'identity.device_revoked');

        return new LoginResult($account, $access);
    }
}
