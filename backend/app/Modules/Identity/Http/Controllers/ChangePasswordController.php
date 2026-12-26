<?php

declare(strict_types=1);

namespace App\Modules\Identity\Http\Controllers;

use App\Modules\Identity\Application\UseCases\ChangePassword;
use App\Modules\Identity\Http\Requests\ChangePasswordRequest;
use Illuminate\Http\JsonResponse;

final class ChangePasswordController
{
    public function __invoke(ChangePasswordRequest $request, ChangePassword $changePassword): JsonResponse
    {
        $user = $request->user();
        $changePassword->handle($user->id, $user->currentAccessToken()->id, $request->validated('current_password'), $request->validated('password'));

        return new JsonResponse(['data' => ['changed' => true]]);
    }
}
