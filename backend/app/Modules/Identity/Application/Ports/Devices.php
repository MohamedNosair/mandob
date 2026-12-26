<?php

declare(strict_types=1);

namespace App\Modules\Identity\Application\Ports;

use App\Modules\Identity\Application\Data\DeviceAccess;

interface Devices
{
    /** Registers the device on first use and replaces its token. Null when the device was revoked. */
    public function grantAccess(int $userId, string $deviceUuid, ?string $appVersion): ?DeviceAccess;

    /** Logs the user out everywhere except where this token is used. */
    public function revokeOtherTokens(int $userId, int $keptTokenId): void;

    public function revokeToken(int $tokenId): void;

    public function revokeTokens(int $userId): void;

    /** For good: the phone can neither sync nor log in again. */
    public function revoke(int $deviceId): void;
}
