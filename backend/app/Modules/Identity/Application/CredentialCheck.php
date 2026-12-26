<?php

declare(strict_types=1);

namespace App\Modules\Identity\Application;

use App\Modules\Identity\Application\Data\Account;
use App\Modules\Identity\Application\Ports\Accounts;
use App\Modules\Identity\Domain\UserRole;
use App\Modules\Tenancy\Application\Contracts\TenantDirectory;
use App\Shared\Exceptions\BusinessRuleException;
use App\Shared\Tenancy\TenantContext;
use Closure;
use SensitiveParameter;

final readonly class CredentialCheck
{
    public function __construct(private TenantDirectory $tenants, private TenantContext $context, private Accounts $accounts) {}

    /**
     * Nobody is logged in yet, so the tenant comes from the company code here and only here.
     *
     * @template TResult
     *
     * @param  Closure(): TResult  $callback
     * @return TResult
     */
    public function inTenant(?string $tenantCode, Closure $callback): mixed
    {
        $tenantId = $this->tenants->findActiveId($tenantCode)
            ?? throw ($this->tenants->isStopped($tenantCode)
                ? BusinessRuleException::because('phone', 'tenancy.suspended')
                : BusinessRuleException::because('tenant_code', 'identity.tenant_code'));

        return $this->context->runAs($tenantId, $callback);
    }

    /** @param  Closure(UserRole): bool  $mayEnter */
    public function verify(string $phone, #[SensitiveParameter] string $password, Closure $mayEnter): Account
    {
        $account = $this->accounts->verify($phone, $password)
            ?? throw BusinessRuleException::because('phone', 'identity.credentials');

        if (! $mayEnter(UserRole::from($account->role))) {
            throw BusinessRuleException::because('phone', 'identity.not_allowed_here');
        }

        return $account->isActive ? $account : throw BusinessRuleException::because('phone', 'identity.inactive');
    }
}
