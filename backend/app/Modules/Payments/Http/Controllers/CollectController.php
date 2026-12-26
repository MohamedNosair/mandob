<?php

declare(strict_types=1);

namespace App\Modules\Payments\Http\Controllers;

use App\Modules\Payments\Application\UseCases\CollectAsAdmin;
use App\Modules\Payments\Http\Requests\CollectRequest;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\Response;

final class CollectController
{
    public function __invoke(CollectRequest $request, string $invoice, CollectAsAdmin $collect): JsonResponse
    {
        $collect->handle($request->user()->id, $invoice, $request->validated('uuid'), $request->integer('amount_minor'));

        return new JsonResponse(['data' => ['uuid' => $request->validated('uuid')]], Response::HTTP_CREATED);
    }
}
