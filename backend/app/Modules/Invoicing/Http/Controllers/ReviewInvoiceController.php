<?php

declare(strict_types=1);

namespace App\Modules\Invoicing\Http\Controllers;

use App\Modules\Invoicing\Http\Requests\ReviewInvoiceRequest;
use App\Modules\Invoicing\Infrastructure\Models\Invoice;
use Illuminate\Http\JsonResponse;

final class ReviewInvoiceController
{
    /** Marks only the reasons the admin saw: another may have arrived while the page was open. */
    public function __invoke(ReviewInvoiceRequest $request, string $invoice): JsonResponse
    {
        Invoice::query()->where('uuid', $invoice)->firstOrFail()
            ->reviewFlags()
            ->whereNull('reviewed_at')
            ->whereIn('reason', $request->validated('reasons'))
            ->update(['reviewed_at' => now(), 'reviewed_by' => $request->user()->id]);

        return new JsonResponse(['data' => ['uuid' => $invoice]]);
    }
}
