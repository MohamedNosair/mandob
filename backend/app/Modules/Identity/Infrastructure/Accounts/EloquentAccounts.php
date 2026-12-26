<?php

declare(strict_types=1);

namespace App\Modules\Identity\Infrastructure\Accounts;

use App\Modules\Identity\Application\Data\Account;
use App\Modules\Identity\Application\Ports\Accounts;
use App\Modules\Identity\Infrastructure\Models\User;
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

    public function changePassword(int $userId, #[SensitiveParameter] string $current, #[SensitiveParameter] string $new): bool
    {
        $user = User::query()->lockForUpdate()->findOrFail($userId);

        return $this->hasher->check($current, $user->password) && $user->fill(['password' => $new])->save();
    }

    public function issueExpiringToken(int $userId): string
    {
        $user = User::query()->findOrFail($userId);
        $user->tokens()->where('expires_at', '<', now())->delete();

        return $user->createToken('admin-panel', ['*'], now()->addHours(config('identity.admin_token_hours')))->plainTextToken;
    }
}
