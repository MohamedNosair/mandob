<?php

declare(strict_types=1);

namespace App\Modules\Identity\Infrastructure\Accounts;

use App\Modules\Identity\Application\Contracts\SellerDirectory;
use App\Modules\Identity\Domain\UserRole;
use App\Modules\Identity\Infrastructure\Models\User;
use DateTimeImmutable;

final class EloquentSellerDirectory implements SellerDirectory
{
    public function isActiveSeller(int $userId): bool
    {
        return User::query()->whereKey($userId)->where(['role' => UserRole::Seller, 'is_active' => true])->exists();
    }

    public function lastSeenAt(int $sellerId): ?DateTimeImmutable
    {
        $lastUsed = User::query()->findOrFail($sellerId)->tokens()->max('last_used_at');

        return $lastUsed === null ? null : new DateTimeImmutable((string) $lastUsed);
    }

    public function names(array $userIds): array
    {
        return User::query()->whereKey($userIds)->pluck('name', 'id')->all();
    }
}
