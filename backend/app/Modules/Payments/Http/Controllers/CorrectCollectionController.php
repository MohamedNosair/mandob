<?php

declare(strict_types=1);

namespace App\Modules\Payments\Http\Controllers;

use App\Modules\Payments\Application\UseCases\CorrectCollection;
use App\Modules\Payments\Http\Requests\CorrectCollectionRequest;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\Response;

final class CorrectCollectionController
{
    public function __invoke(CorrectCollectionRequest $request, string $invoice, string $payment, CorrectCollection $correct): JsonResponse
    {
        $correct->handle($invoice, $payment, $request->integer('was_minor'), $request->correction());

        return new JsonResponse(['data' => ['uuid' => $payment]], Response::HTTP_CREATED);
    }
}
