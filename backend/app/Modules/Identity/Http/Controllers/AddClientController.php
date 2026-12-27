<?php

declare(strict_types=1);

namespace App\Modules\Identity\Http\Controllers;

use App\Modules\Identity\Application\UseCases\AddClient;
use App\Modules\Identity\Http\Requests\AddClientRequest;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\Response;

final class AddClientController
{
    public function __invoke(AddClientRequest $request, AddClient $add): JsonResponse
    {
        $id = $add->handle($request->validated('name'), $request->validated('code'), $request->validated('ends_on'), $request->admin());

        return new JsonResponse(['data' => ['id' => $id]], Response::HTTP_CREATED);
    }
}
