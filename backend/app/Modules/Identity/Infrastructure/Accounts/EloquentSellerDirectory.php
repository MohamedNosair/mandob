<?php

declare(strict_types=1);

namespace App\Modules\Identity\Infrastructure\Accounts;

use App\Modules\Identity\Application\Contracts\SellerDirectory;
use App\Modules\Identity\Domain\UserRole;
use App\Modules\Identity\Infrastructure\Models\Device;
use App\Modules\Identity\Infrastructure\Models\User;
use App\Shared\Tenancy\TenantContext;
use App\Shared\Tenancy\TenantScope;
use Illuminate\Database\Eloquent\Builder;

final readonly class EloquentSellerDirectory implements SellerDirectory
{
    public function __construct(private TenantContext $context) {}

    public function isActiveSeller(int $userId): bool
    {
        return User::query()->whoSell()->whereKey($userId)->where(['is_active' => true, 'may_sell' => true])->exists();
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
        return User::query()->withoutGlobalScope(TenantScope::class)
            ->whereKey($userIds)
            ->where(fn (Builder $known) => $known->where('tenant_id', $this->context->id())->orWhere('role', UserRole::SuperAdmin))
            ->pluck('name', 'id')->all();
    }
}
