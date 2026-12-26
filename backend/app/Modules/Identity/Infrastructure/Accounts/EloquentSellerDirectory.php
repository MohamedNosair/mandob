<?php

declare(strict_types=1);

namespace App\Modules\Identity\Infrastructure\Accounts;

use App\Modules\Identity\Application\Contracts\SellerDirectory;
use App\Modules\Identity\Domain\UserRole;
use App\Modules\Identity\Infrastructure\Models\User;

final class EloquentSellerDirectory implements SellerDirectory
{
    public function isActiveSeller(int $userId): bool
    {
        return User::query()->whereKey($userId)->where(['role' => UserRole::Seller, 'is_active' => true])->exists();
    }

    public function names(array $sellerIds): array
    {
        return User::query()->whereKey($sellerIds)->pluck('name', 'id')->all();
    }
}
