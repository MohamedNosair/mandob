<?php

declare(strict_types=1);

namespace App\Modules\Identity\Http\Controllers;

use App\Modules\Identity\Application\Ports\SecondFactors;
use App\Modules\Identity\Application\UseCases\ConfirmSecondFactor;
use App\Modules\Identity\Application\UseCases\StartSecondFactor;
use App\Modules\Identity\Application\UseCases\StopSecondFactor;
use App\Modules\Identity\Http\Requests\CodeRequest;
use App\Modules\Identity\Http\Requests\CurrentPasswordRequest;
use App\Modules\Identity\Http\Requests\PasswordAndCodeRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class SecondFactorController
{
    public function show(Request $request, SecondFactors $factors): JsonResponse
    {
        $userId = $request->user()->id;

        return new JsonResponse(['data' => ['is_on' => $factors->isOn($userId), 'recovery_codes_left' => $factors->recoveryCodesLeft($userId)]]);
    }

    public function start(CurrentPasswordRequest $request, StartSecondFactor $start): JsonResponse
    {
        $user = $request->user();
        $secret = $start->handle($user->id, $request->validated('current_password'));
        $issuer = config('identity.second_factor.issuer');

        return new JsonResponse(['data' => [
            'secret' => $secret,
            'uri' => 'otpauth://totp/'.rawurlencode("{$issuer}:{$user->phone}").'?'.http_build_query(['secret' => $secret, 'issuer' => $issuer]),
        ]]);
    }

    public function confirm(CodeRequest $request, ConfirmSecondFactor $confirm): JsonResponse
    {
        $user = $request->user();

        return new JsonResponse(['data' => ['recovery_codes' => $confirm->handle($user->id, $user->currentAccessToken()->id, $request->validated('code'))]]);
    }

    public function stop(PasswordAndCodeRequest $request, StopSecondFactor $stop): JsonResponse
    {
        $stop->handle($request->user()->id, $request->validated('current_password'), $request->validated('code'));

        return new JsonResponse(['data' => ['is_on' => false]]);
    }
}
