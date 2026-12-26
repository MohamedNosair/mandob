<?php

declare(strict_types=1);

namespace App\Modules\Identity\Application\UseCases;

use App\Modules\Identity\Application\CredentialCheck;
use App\Modules\Identity\Application\Data\AdminLoginResult;
use App\Modules\Identity\Application\Ports\Accounts;
use App\Modules\Identity\Application\SecondFactorCheck;
use App\Modules\Identity\Domain\UserRole;
use SensitiveParameter;

/** The admin panel: no device to register, and a token that expires. */
final readonly class LogInAdmin
{
    public function __construct(private CredentialCheck $credentials, private SecondFactorCheck $secondFactor, private Accounts $accounts) {}

    public function handle(string $phone, #[SensitiveParameter] string $password, ?string $tenantCode, #[SensitiveParameter] ?string $code): AdminLoginResult
    {
        return $this->credentials->inTenant($tenantCode, function () use ($phone, $password, $code): AdminLoginResult {
            $account = $this->credentials->verify($phone, $password, fn (UserRole $role): bool => $role === UserRole::Admin);
            $this->secondFactor->verify($account->id, $code);

            return new AdminLoginResult($account, $this->accounts->issueExpiringToken($account->id));
        });
    }
}
