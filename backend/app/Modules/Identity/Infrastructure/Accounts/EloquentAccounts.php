<?php

declare(strict_types=1);

namespace App\Modules\Identity\Infrastructure\Accounts;

use App\Modules\Identity\Application\Data\Account;
use App\Modules\Identity\Application\Data\Membership;
use App\Modules\Identity\Application\Data\NewAdmin;
use App\Modules\Identity\Application\Ports\Accounts;
use App\Modules\Identity\Application\Ports\PlatformAccounts;
use App\Modules\Identity\Domain\UserRole;
use App\Modules\Identity\Infrastructure\Models\User;
use App\Shared\Exceptions\BusinessRuleException;
use App\Shared\Tenancy\TenantScope;
use Illuminate\Contracts\Hashing\Hasher;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\NewAccessToken;
use SensitiveParameter;

final readonly class EloquentAccounts implements Accounts, PlatformAccounts
{
    public function __construct(private Hasher $hasher) {}

    public function matching(string $phone, #[SensitiveParameter] string $password, ?int $companyId): array
    {
        // Across companies on purpose: this is how the company is found. Super admins have a login of their own.
        $users = User::query()->withoutGlobalScope(TenantScope::class)->whereNotNull('tenant_id')->where('phone', $phone)
            ->when($companyId !== null, fn (Builder $query) => $query->where('tenant_id', $companyId))
            ->get()->all() ?: [null];

        return array_values(array_filter(array_map(function (?User $user) use ($password): ?Membership {
            $account = $this->check($user, $password);

            return $account === null || $user?->tenant_id === null ? null : new Membership($user->tenant_id, $account);
        }, $users)));
    }

    public function verifySuperAdmin(string $phone, #[SensitiveParameter] string $password): ?Account
    {
        return $this->check($this->superAdmins()->where('phone', $phone)->first(), $password);
    }

    private function check(?User $user, #[SensitiveParameter] string $password): ?Account
    {
        if ($user === null) {
            // Spend the same time as a real check, so timing does not reveal which phones exist.
            $this->hasher->make($password);

            return null;
        }

        return $this->hasher->check($password, $user->password)
            ? new Account($user->id, $user->name, $user->phone, $user->role->value, $user->is_active, $user->maySell())
            : null;
    }

    public function hasPassword(int $userId, #[SensitiveParameter] string $password): bool
    {
        return $this->hasher->check($password, User::query()->findOrFail($userId)->password);
    }

    public function changePassword(int $userId, #[SensitiveParameter] string $current, #[SensitiveParameter] string $new): bool
    {
        $user = User::query()->lockForUpdate()->findOrFail($userId);

        return $this->hasher->check($current, $user->password) && $user->fill(['password' => $new])->save();
    }

    public function addAdmin(NewAdmin $admin): void
    {
        $user = new User(['name' => $admin->name, 'phone' => $admin->phone, 'password' => $admin->password])
            ->forceFill(['role' => UserRole::Admin, 'may_sell' => $admin->maySell]);
        BusinessRuleException::whenTaken(fn (): bool => $user->save(), 'phone', 'identity.phone_taken');
    }

    public function letAdminSell(int $adminId, bool $maySell): void
    {
        User::query()->where('role', UserRole::Admin)->findOrFail($adminId)->forceFill(['may_sell' => $maySell])->save();
    }

    public function findAdmin(string $phone): ?int
    {
        return User::query()->where(['phone' => $phone, 'role' => UserRole::Admin])->first()?->id;
    }

    public function issueExpiringToken(int $userId): string
    {
        return $this->tokenFor(User::query()->findOrFail($userId))->plainTextToken;
    }

    public function issueSuperAdminToken(int $userId): string
    {
        return $this->tokenFor($this->superAdmins()->findOrFail($userId))->plainTextToken;
    }

    public function issueEntryToken(int $userId, int $companyId): string
    {
        $token = $this->tokenFor($this->superAdmins()->findOrFail($userId));
        $token->accessToken->forceFill(['entered_tenant_id' => $companyId])->save();

        return $token->plainTextToken;
    }

    public function saveSuperAdmin(string $name, string $phone, #[SensitiveParameter] string $password): void
    {
        DB::transaction(function () use ($name, $phone, $password): void {
            $user = $this->superAdmins()->where('phone', $phone)->lockForUpdate()->first() ?? new User;
            $user->fill(['name' => $name, 'phone' => $phone, 'password' => $password])->forceFill(['role' => UserRole::SuperAdmin]);
            // Quietly: the model event would ask for a company, and this account has none.
            $user->saveQuietly();
            $user->tokens()->delete();
        });
    }

    /** @return Builder<User> */
    private function superAdmins(): Builder
    {
        return User::query()->withoutGlobalScope(TenantScope::class)->where('role', UserRole::SuperAdmin);
    }

    private function tokenFor(User $user): NewAccessToken
    {
        $user->tokens()->where('expires_at', '<', now())->delete();

        return $user->createToken('admin-panel', ['*'], now()->addHours(config('identity.admin_token_hours')));
    }
}
