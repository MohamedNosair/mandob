<?php

declare(strict_types=1);

namespace App\Modules\Identity\Http\Controllers;

use App\Modules\Identity\Application\UseCases\LogInAdmin;
use App\Modules\Identity\Http\Requests\AdminLoginRequest;
use Illuminate\Http\JsonResponse;

final class LogInAdminController
{
    public function __invoke(AdminLoginRequest $request, LogInAdmin $logIn): JsonResponse
    {
        $result = $logIn->handle($request->validated('phone'), $request->validated('password'), $request->validated('tenant_code'), $request->validated('code'));

        return new JsonResponse(['data' => [
            'token' => $result->token,
            'user' => ['name' => $result->account->name, 'phone' => $result->account->phone, 'may_sell' => $result->account->maySell],
        ]]);
    }
}
