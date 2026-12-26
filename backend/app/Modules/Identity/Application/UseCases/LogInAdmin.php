<?php

declare(strict_types=1);

namespace App\Modules\Identity\Application\UseCases;

use App\Modules\Identity\Application\CredentialCheck;
use App\Modules\Identity\Application\Data\AdminLoginResult;
use App\Modules\Identity\Application\Ports\Accounts;
use App\Modules\Identity\Domain\UserRole;
use SensitiveParameter;

/** The admin panel: no device to register, and a token that expires. */
final readonly class LogInAdmin
{
    public function __construct(private CredentialCheck $credentials, private Accounts $accounts) {}

    public function handle(string $phone, #[SensitiveParameter] string $password, ?string $tenantCode): AdminLoginResult
    {
        return $this->credentials->inTenant($tenantCode, function () use ($phone, $password): AdminLoginResult {
            $account = $this->credentials->verify($phone, $password, UserRole::Admin);

            return new AdminLoginResult($account, $this->accounts->issueExpiringToken($account->id));
        });
    }
}
