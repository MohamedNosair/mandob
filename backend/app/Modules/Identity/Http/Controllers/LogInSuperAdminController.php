<?php

declare(strict_types=1);

namespace App\Modules\Identity\Http\Controllers;

use App\Modules\Identity\Application\UseCases\LogInSuperAdmin;
use App\Modules\Identity\Http\Requests\AdminLoginRequest;
use Illuminate\Http\JsonResponse;

final class LogInSuperAdminController
{
    public function __invoke(AdminLoginRequest $request, LogInSuperAdmin $logIn): JsonResponse
    {
        $result = $logIn->handle($request->validated('phone'), $request->validated('password'));

        return new JsonResponse(['data' => [
            'token' => $result->token,
            'user' => ['name' => $result->account->name, 'phone' => $result->account->phone],
        ]]);
    }
}
