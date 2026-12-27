<?php

declare(strict_types=1);

namespace App\Modules\Identity\Application\UseCases;

use App\Modules\Identity\Application\CredentialCheck;
use App\Modules\Identity\Application\Data\Account;
use App\Modules\Identity\Application\Data\LoginAttempt;
use App\Modules\Identity\Application\Data\LoginResult;
use App\Modules\Identity\Application\Ports\Devices;
use App\Modules\Identity\Application\SecondFactorCheck;
use App\Shared\Exceptions\BusinessRuleException;
use App\Shared\Tenancy\TenantContext;

/** Anyone who sells, on a phone. An admin who sells gets a seller's rights here, never the panel's. */
final readonly class LogIn
{
    public function __construct(
        private CredentialCheck $credentials,
        private SecondFactorCheck $secondFactor,
        private Devices $devices,
        private TenantContext $context,
    ) {}

    public function handle(LoginAttempt $attempt): LoginResult
    {
        $member = $this->credentials->verify($attempt->phone, $attempt->password, $attempt->tenantCode, fn (Account $account): bool => $account->maySell);

        return $this->context->runAs($member->companyId, fn (): LoginResult => $this->openOnDevice($member->account, $attempt));
    }

    private function openOnDevice(Account $account, LoginAttempt $attempt): LoginResult
    {
        $this->secondFactor->verify($account->id, $attempt->code);

        $access = $this->devices->grantAccess($account->id, $attempt->deviceUuid, $attempt->appVersion)
            ?? throw BusinessRuleException::because('device_uuid', 'identity.device_revoked');

        return new LoginResult($account, $access);
    }
}
