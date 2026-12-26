<?php

declare(strict_types=1);

namespace App\Modules\Identity\Infrastructure\Devices;

use App\Modules\Identity\Application\Data\DeviceAccess;
use App\Modules\Identity\Application\Ports\Devices;
use App\Modules\Identity\Infrastructure\Models\Device;
use App\Modules\Identity\Infrastructure\Models\PersonalAccessToken;
use App\Modules\Identity\Infrastructure\Models\User;
use App\Modules\Tenancy\Application\Contracts\TenantDirectory;
use App\Shared\Tenancy\TenantContext;
use Illuminate\Support\Facades\DB;

final readonly class EloquentDevices implements Devices
{
    private const int DEADLOCK_ATTEMPTS = 3;

    public function __construct(private TenantDirectory $tenants, private TenantContext $context) {}

    public function grantAccess(int $userId, string $deviceUuid, ?string $appVersion): ?DeviceAccess
    {
        return DB::transaction(function () use ($userId, $deviceUuid, $appVersion): ?DeviceAccess {
            $this->tenants->lock($this->context->id());

            $device = Device::query()->where(['user_id' => $userId, 'device_uuid' => $deviceUuid])->first()
                ?? $this->newDevice($userId, $deviceUuid);

            if ($device->revoked_at !== null) {
                return null;
            }

            $device->fill(['app_version' => $appVersion])->save();

            return new DeviceAccess($this->replaceToken($device), $device->invoicePrefix());
        }, self::DEADLOCK_ATTEMPTS);
    }

    public function revokeOtherTokens(int $userId, int $keptTokenId): void
    {
        User::query()->findOrFail($userId)->tokens()->whereKeyNot($keptTokenId)->delete();
    }

    public function revokeToken(int $tokenId): void
    {
        PersonalAccessToken::query()->whereKey($tokenId)->delete();
    }

    public function revokeTokens(int $userId): void
    {
        User::query()->findOrFail($userId)->tokens()->delete();
    }

    public function revoke(int $deviceId): void
    {
        DB::transaction(function () use ($deviceId): void {
            $device = Device::query()->lockForUpdate()->findOrFail($deviceId);

            if ($device->revoked_at === null) {
                $device->forceFill(['revoked_at' => now()])->save();
            }

            PersonalAccessToken::query()->where('device_id', $deviceId)->delete();
        });
    }

    private function newDevice(int $userId, string $deviceUuid): Device
    {
        return new Device()->forceFill([
            'user_id' => $userId,
            'device_uuid' => $deviceUuid,
            'number' => (int) Device::query()->max('number') + 1,
            'revoked_at' => null,
        ]);
    }

    private function replaceToken(Device $device): string
    {
        PersonalAccessToken::query()->where('device_id', $device->id)->delete();

        $token = User::query()->findOrFail($device->user_id)->createToken('device');
        $token->accessToken->forceFill(['device_id' => $device->id])->save();

        return $token->plainTextToken;
    }
}
