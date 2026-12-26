<?php

declare(strict_types=1);

namespace App\Modules\Identity\Http\Controllers;

use App\Modules\Identity\Application\Ports\Devices;
use Illuminate\Http\JsonResponse;

final class RevokeDeviceController
{
    public function __invoke(int $device, Devices $devices): JsonResponse
    {
        $devices->revoke($device);

        return new JsonResponse(['data' => ['revoked' => true]]);
    }
}
