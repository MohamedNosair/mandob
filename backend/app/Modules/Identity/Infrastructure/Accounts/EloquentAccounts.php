<?php

declare(strict_types=1);

namespace App\Modules\Identity\Infrastructure\Accounts;

use App\Modules\Identity\Application\Data\Account;
use App\Modules\Identity\Application\Ports\Accounts;
use App\Modules\Identity\Domain\UserRole;
use App\Modules\Identity\Infrastructure\Models\User;
use App\Shared\Exceptions\BusinessRuleException;
use Illuminate\Contracts\Hashing\Hasher;
use SensitiveParameter;

final readonly class EloquentAccounts implements Accounts
{
    public function __construct(private Hasher $hasher) {}

    public function verify(string $phone, #[SensitiveParameter] string $password): ?Account
    {
        $user = User::query()->where('phone', $phone)->first();

        if ($user === null) {
            // Spend the same time as a real check, so timing does not reveal which phones exist.
            $this->hasher->make($password);

            return null;
        }

        return $this->hasher->check($password, $user->password)
            ? new Account($user->id, $user->name, $user->phone, $user->role->value, $user->is_active)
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

    public function addAdmin(string $name, string $phone, #[SensitiveParameter] string $password): void
    {
        $admin = new User(['name' => $name, 'phone' => $phone, 'password' => $password])->forceFill(['role' => UserRole::Admin]);
        BusinessRuleException::whenTaken(fn (): bool => $admin->save(), 'phone', 'identity.phone_taken');
    }

    public function findAdmin(string $phone): ?int
    {
        return User::query()->where(['phone' => $phone, 'role' => UserRole::Admin])->first()?->id;
    }

    public function issueExpiringToken(int $userId): string
    {
        $user = User::query()->findOrFail($userId);
        $user->tokens()->where('expires_at', '<', now())->delete();

        return $user->createToken('admin-panel', ['*'], now()->addHours(config('identity.admin_token_hours')))->plainTextToken;
    }
}
