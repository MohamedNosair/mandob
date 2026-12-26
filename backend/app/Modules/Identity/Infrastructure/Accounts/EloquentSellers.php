<?php

declare(strict_types=1);

namespace App\Modules\Identity\Infrastructure\Accounts;

use App\Modules\Identity\Application\Data\SellerProfile;
use App\Modules\Identity\Application\Ports\Sellers;
use App\Modules\Identity\Domain\UserRole;
use App\Modules\Identity\Infrastructure\Models\User;
use App\Shared\Exceptions\BusinessRuleException;
use Illuminate\Support\Facades\DB;
use SensitiveParameter;

final class EloquentSellers implements Sellers
{
    public function add(SellerProfile $profile, #[SensitiveParameter] string $password, int $adminId): int
    {
        $seller = new User(['name' => $profile->name, 'phone' => $profile->phone, 'password' => $password])
            ->forceFill(['role' => UserRole::Seller, 'created_by' => $adminId]);
        $this->save($seller);

        return $seller->id;
    }

    public function update(int $sellerId, SellerProfile $profile): void
    {
        $this->save($this->seller($sellerId)->fill(['name' => $profile->name, 'phone' => $profile->phone]));
    }

    public function setActive(int $sellerId, bool $isActive): void
    {
        DB::transaction(function () use ($sellerId, $isActive): void {
            $seller = $this->seller($sellerId);

            // A repeated request must not move the moment that decides which offline sales need review.
            if ($seller->is_active !== $isActive) {
                $seller->forceFill(['is_active' => $isActive, 'deactivated_at' => $isActive ? null : now()])->save();
            }
        });
    }

    public function resetPassword(int $sellerId, #[SensitiveParameter] string $password): bool
    {
        $seller = $this->seller($sellerId);

        return $seller->is_active && $seller->fill(['password' => $password])->save();
    }

    /** Locks the row when called inside a transaction. */
    private function seller(int $sellerId): User
    {
        return User::query()->where('role', UserRole::Seller)->lockForUpdate()->findOrFail($sellerId);
    }

    private function save(User $seller): void
    {
        BusinessRuleException::whenTaken(fn (): bool => $seller->save(), 'phone', 'identity.phone_taken');
    }
}
