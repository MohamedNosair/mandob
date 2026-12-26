<?php

declare(strict_types=1);

namespace App\Modules\Identity\Infrastructure\Devices;

use App\Modules\Identity\Application\Contracts\CurrentSellerDevice;
use App\Modules\Identity\Application\Contracts\SellerDevice;
use App\Modules\Identity\Domain\UserRole;
use App\Modules\Identity\Infrastructure\Models\Device;
use App\Modules\Identity\Infrastructure\Models\PersonalAccessToken;
use App\Modules\Identity\Infrastructure\Models\User;
use Illuminate\Http\Request;

final readonly class TokenSellerDevice implements CurrentSellerDevice
{
    public function __construct(private Request $request) {}

    public function resolve(): ?SellerDevice
    {
        $user = $this->request->user();
        $token = $user instanceof User ? $user->currentAccessToken() : null;

        if (! $token instanceof PersonalAccessToken || $user->role !== UserRole::Seller) {
            return null;
        }

        $device = Device::query()->whereNull('revoked_at')->where('user_id', $user->id)->find($token->device_id);

        return $device === null ? null : new SellerDevice(
            $device->id,
            $user->id,
            $device->invoicePrefix(),
            $user->is_active,
            $user->deactivated_at?->toDateTimeImmutable(),
        );
    }
}
