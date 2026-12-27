<?php

declare(strict_types=1);

namespace App\Modules\Identity\Application;

use App\Modules\Identity\Application\Data\Account;
use App\Modules\Identity\Application\Data\Membership;
use App\Modules\Identity\Application\Ports\Accounts;
use App\Modules\Tenancy\Application\Contracts\TenantDirectory;
use App\Shared\Exceptions\BusinessRuleException;
use Closure;
use SensitiveParameter;

/**
 * Nobody is logged in yet, so the company comes from the phone and the password. A company code is needed only by
 * someone who uses the same two in several companies.
 */
final readonly class CredentialCheck
{
    public function __construct(private TenantDirectory $tenants, private Accounts $accounts) {}

    /** @param  Closure(Account): bool  $mayEnter */
    public function verify(string $phone, #[SensitiveParameter] string $password, ?string $tenantCode, Closure $mayEnter): Membership
    {
        $companyId = $tenantCode === null ? null : $this->companyOf($tenantCode);
        // Everything below is told only to someone who knows the password.
        $known = $this->accounts->matching($phone, $password, $companyId) ?: throw BusinessRuleException::because('phone', 'identity.credentials');

        $open = $this->tenants->openAmong(array_column($known, 'companyId'));
        $inOpen = $this->only($known, fn (Membership $member): bool => in_array($member->companyId, $open, true), 'tenancy.suspended');
        $allowed = $this->only($inOpen, fn (Membership $member): bool => $mayEnter($member->account), 'identity.not_allowed_here');
        $active = $this->only($allowed, fn (Membership $member): bool => $member->account->isActive, 'identity.inactive');

        return count($active) === 1 ? $active[0] : throw BusinessRuleException::because('tenant_code', 'identity.several_companies');
    }

    private function companyOf(string $tenantCode): int
    {
        return $this->tenants->findActiveId($tenantCode)
            ?? throw ($this->tenants->isStopped($tenantCode)
                ? BusinessRuleException::because('phone', 'tenancy.suspended')
                : BusinessRuleException::because('tenant_code', 'identity.tenant_code'));
    }

    /**
     * @param  list<Membership>  $members
     * @param  Closure(Membership): bool  $isWanted
     * @return non-empty-list<Membership>
     */
    private function only(array $members, Closure $isWanted, string $refusal): array
    {
        return array_values(array_filter($members, $isWanted)) ?: throw BusinessRuleException::because('phone', $refusal);
    }
}
