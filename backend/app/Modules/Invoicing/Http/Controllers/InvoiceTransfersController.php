<?php

declare(strict_types=1);

namespace App\Modules\Invoicing\Http\Controllers;

use App\Modules\Identity\Application\Contracts\SellerDirectory;
use App\Modules\Invoicing\Application\Ports\Collectors;
use App\Modules\Invoicing\Application\UseCases\MoveInvoices;
use App\Modules\Invoicing\Http\Requests\MoveInvoicesRequest;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\Response;

final class InvoiceTransfersController
{
    /** What would move, and whether the seller's phone may still hold money the server has not heard of. */
    public function preview(int $seller, Collectors $collectors, SellerDirectory $sellers): JsonResponse
    {
        return new JsonResponse(['data' => [...$collectors->open($seller), 'last_seen_at' => $sellers->lastSeenAt($seller)?->format(DATE_ATOM)]]);
    }

    public function store(MoveInvoicesRequest $request, MoveInvoices $move): JsonResponse
    {
        $moved = $move->handle($request->integer('from_seller_id'), $request->integer('to_seller_id'), $request->user()->id);

        return new JsonResponse(['data' => ['moved' => $moved]], Response::HTTP_CREATED);
    }
}
