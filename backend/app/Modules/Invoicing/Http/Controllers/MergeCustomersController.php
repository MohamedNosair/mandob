<?php

declare(strict_types=1);

namespace App\Modules\Invoicing\Http\Controllers;

use App\Modules\Invoicing\Application\UseCases\MergeCustomers;
use App\Modules\Invoicing\Http\Requests\MergeCustomersRequest;
use Illuminate\Http\JsonResponse;

final class MergeCustomersController
{
    public function __invoke(MergeCustomersRequest $request, int $customer, MergeCustomers $merge): JsonResponse
    {
        $merge->handle($customer, $request->integer('into_id'), $request->user()->id);

        return new JsonResponse(['data' => ['id' => $request->integer('into_id')]]);
    }
}
