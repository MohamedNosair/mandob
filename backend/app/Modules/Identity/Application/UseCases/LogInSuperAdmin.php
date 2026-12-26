<?php

declare(strict_types=1);

namespace App\Modules\Identity\Application\UseCases;

use App\Modules\Identity\Application\Data\AdminLoginResult;
use App\Modules\Identity\Application\Ports\PlatformAccounts;
use App\Shared\Exceptions\BusinessRuleException;
use SensitiveParameter;

final readonly class LogInSuperAdmin
{
    public function __construct(private PlatformAccounts $accounts) {}

    public function handle(string $phone, #[SensitiveParameter] string $password): AdminLoginResult
    {
        $account = $this->accounts->verifySuperAdmin($phone, $password)
            ?? throw BusinessRuleException::because('phone', 'identity.credentials');

        if (! $account->isActive) {
            throw BusinessRuleException::because('phone', 'identity.inactive');
        }

        return new AdminLoginResult($account, $this->accounts->issueSuperAdminToken($account->id));
    }
}
