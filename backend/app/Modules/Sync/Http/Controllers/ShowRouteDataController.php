<?php

declare(strict_types=1);

namespace App\Modules\Sync\Http\Controllers;

use App\Modules\Sync\Application\UseCases\CollectRouteData;
use App\Modules\Sync\Http\Requests\RouteDataRequest;
use Illuminate\Http\JsonResponse;

final class ShowRouteDataController
{
    /** Answers 304 when nothing changed, so opening the app on a weak network costs almost nothing. */
    public function __invoke(RouteDataRequest $request, CollectRouteData $collect): JsonResponse
    {
        $response = new JsonResponse(['data' => $collect->handle($request->sellerDevice()->sellerId)]);
        $response->setEtag(hash('xxh128', (string) $response->getContent()), weak: true);
        $response->isNotModified($request);

        return $response;
    }
}
