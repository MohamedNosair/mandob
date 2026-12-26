<?php

declare(strict_types=1);

namespace App\Modules\Identity\Application\UseCases;

use App\Modules\Identity\Application\CredentialCheck;
use App\Modules\Identity\Application\Data\LoginAttempt;
use App\Modules\Identity\Application\Data\LoginResult;
use App\Modules\Identity\Application\Ports\Devices;
use App\Modules\Identity\Application\SecondFactorCheck;
use App\Modules\Identity\Domain\UserRole;
use App\Shared\Exceptions\BusinessRuleException;

/** Anyone who sells, on a phone. An admin gets a seller's rights here, never the panel's. */
final readonly class LogIn
{
    public function __construct(private CredentialCheck $credentials, private SecondFactorCheck $secondFactor, private Devices $devices) {}

    public function handle(LoginAttempt $attempt): LoginResult
    {
        return $this->credentials->inTenant($attempt->tenantCode, fn (): LoginResult => $this->logInToTenant($attempt));
    }

    private function logInToTenant(LoginAttempt $attempt): LoginResult
    {
        $account = $this->credentials->verify($attempt->phone, $attempt->password, fn (UserRole $role): bool => $role->maySell());
        $this->secondFactor->verify($account->id, $attempt->code);

        $access = $this->devices->grantAccess($account->id, $attempt->deviceUuid, $attempt->appVersion)
            ?? throw BusinessRuleException::because('device_uuid', 'identity.device_revoked');

        return new LoginResult($account, $access);
    }
}
