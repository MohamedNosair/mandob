<?php

declare(strict_types=1);

namespace App\Modules\Identity\Http\Controllers;

use App\Modules\Identity\Application\UseCases\LogIn;
use App\Modules\Identity\Http\Requests\LoginRequest;
use App\Modules\Identity\Http\Resources\LoginResource;

final class LogInController
{
    public function __invoke(LoginRequest $request, LogIn $logIn): LoginResource
    {
        return new LoginResource($logIn->handle($request->toAttempt()));
    }
}
