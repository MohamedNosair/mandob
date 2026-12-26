<?php

declare(strict_types=1);

namespace App\Modules\Identity\Application\UseCases;

use App\Modules\Identity\Application\CredentialCheck;
use App\Modules\Identity\Application\Data\LoginAttempt;
use App\Modules\Identity\Application\Data\LoginResult;
use App\Modules\Identity\Application\Ports\Devices;
use App\Modules\Identity\Domain\UserRole;
use App\Shared\Exceptions\BusinessRuleException;

/** A seller on a phone. */
final readonly class LogIn
{
    public function __construct(private CredentialCheck $credentials, private Devices $devices) {}

    public function handle(LoginAttempt $attempt): LoginResult
    {
        return $this->credentials->inTenant($attempt->tenantCode, fn (): LoginResult => $this->logInToTenant($attempt));
    }

    private function logInToTenant(LoginAttempt $attempt): LoginResult
    {
        $account = $this->credentials->verify($attempt->phone, $attempt->password, UserRole::Seller);

        $access = $this->devices->grantAccess($account->id, $attempt->deviceUuid, $attempt->appVersion)
            ?? throw BusinessRuleException::because('device_uuid', 'identity.device_revoked');

        return new LoginResult($account, $access);
    }
}
