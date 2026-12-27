<?php

declare(strict_types=1);

namespace App\Modules\Identity\Infrastructure\Accounts;

use App\Modules\Identity\Application\Ports\CompanyPeople;
use App\Modules\Identity\Domain\UserRole;
use App\Modules\Identity\Infrastructure\Models\PersonalAccessToken;
use App\Modules\Identity\Infrastructure\Models\User;
use App\Shared\Tenancy\TenantScope;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

final class EloquentCompanyPeople implements CompanyPeople
{
    public function all(): array
    {
        $lastSeen = $this->lastSeen();

        return array_values(User::query()->withoutGlobalScope(TenantScope::class)
            ->whereNotNull('tenant_id')->where('is_active', true)->orderBy('name')->get(['id', 'tenant_id', 'name', 'phone', 'role', 'may_sell'])
            ->groupBy('tenant_id')
            ->map(fn (Collection $people, int $companyId): array => [
                'company_id' => $companyId,
                'admins' => array_values($people->where('role', UserRole::Admin)->map(fn (User $admin): array => ['id' => $admin->id, 'name' => $admin->name, 'phone' => $admin->phone, 'may_sell' => $admin->maySell()])->all()),
                'sellers_count' => $people->where('role', UserRole::Seller)->count(),
                'last_seen_at' => isset($lastSeen[$companyId]) ? Carbon::parse($lastSeen[$companyId])->toIso8601String() : null,
            ])->all());
    }

    /** @return array<int, string|null> by company; people who are logged out do not count */
    private function lastSeen(): array
    {
        return PersonalAccessToken::query()->join('users', 'users.id', '=', 'personal_access_tokens.tokenable_id')
            ->where('tokenable_type', new User()->getMorphClass())->whereNotNull('users.tenant_id')
            ->groupBy('users.tenant_id')->selectRaw('users.tenant_id, MAX(personal_access_tokens.last_used_at) AS seen')
            ->toBase()->pluck('seen', 'tenant_id')->all();
    }
}
