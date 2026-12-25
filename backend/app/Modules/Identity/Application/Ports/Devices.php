<?php

declare(strict_types=1);

namespace App\Modules\Identity\Application\Ports;

use App\Modules\Identity\Application\Data\DeviceAccess;

interface Devices
{
    /** Registers the device on first use and replaces its token. Null when the device was revoked. */
    public function grantAccess(int $userId, string $deviceUuid, ?string $appVersion): ?DeviceAccess;
}
