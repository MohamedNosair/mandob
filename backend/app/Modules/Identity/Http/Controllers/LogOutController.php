<?php

declare(strict_types=1);

namespace App\Modules\Identity\Http\Controllers;

use App\Modules\Identity\Application\Ports\Devices;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class LogOutController
{
    public function __invoke(Request $request, Devices $devices): JsonResponse
    {
        $devices->revokeToken($request->user()->currentAccessToken()->id);

        return new JsonResponse(['data' => ['logged_out' => true]]);
    }
}
