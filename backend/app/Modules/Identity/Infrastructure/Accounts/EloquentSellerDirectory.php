<?php

declare(strict_types=1);

namespace App\Modules\Identity\Infrastructure\Accounts;

use App\Modules\Identity\Application\Contracts\SellerDirectory;
use App\Modules\Identity\Infrastructure\Models\Device;
use App\Modules\Identity\Infrastructure\Models\User;

final class EloquentSellerDirectory implements SellerDirectory
{
    public function isActiveSeller(int $userId): bool
    {
        return User::query()->whoSell()->whereKey($userId)->where('is_active', true)->exists();
    }

    public function phones(int $sellerId): array
    {
        $seller = User::query()->findOrFail($sellerId); // 404 for another company's seller

        return array_values(Device::query()->where('user_id', $seller->id)->whereNull('revoked_at')->with('token')->orderBy('number')->get()
            ->map(fn (Device $device): array => [
                'invoice_prefix' => $device->invoicePrefix(),
                'last_seen_at' => $device->lastSeenAt()?->toIso8601String(),
            ])->all());
    }

    public function all(): array
    {
        return User::query()->whoSell()->orderBy('name')->pluck('name', 'id')->all();
    }

    public function names(array $userIds): array
    {
        return User::query()->whereKey($userIds)->pluck('name', 'id')->all();
    }
}
