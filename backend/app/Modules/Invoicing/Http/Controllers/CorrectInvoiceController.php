<?php

declare(strict_types=1);

namespace App\Modules\Invoicing\Http\Controllers;

use App\Modules\Invoicing\Application\UseCases\CorrectInvoice;
use App\Modules\Invoicing\Http\Requests\CorrectInvoiceRequest;
use Illuminate\Http\JsonResponse;

final class CorrectInvoiceController
{
    public function __invoke(CorrectInvoiceRequest $request, string $invoice, CorrectInvoice $correct): JsonResponse
    {
        $correct->handle($invoice, $request->change());

        return new JsonResponse(['data' => ['uuid' => $invoice]]);
    }
}
