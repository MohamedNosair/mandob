<?php

declare(strict_types=1);

namespace App\Modules\Reporting\Http\Controllers;

use App\Modules\Customers\Application\Contracts\CustomerDirectory;
use App\Modules\Reporting\Application\UseCases\ListDebts;
use App\Modules\Reporting\Application\UseCases\ListInvoices;
use App\Modules\Reporting\Application\UseCases\ShowInvoice;
use App\Modules\Reporting\Application\UseCases\ShowMap;
use App\Modules\Reporting\Http\Requests\DebtsRequest;
use App\Modules\Reporting\Http\Requests\InvoiceFilterRequest;
use Illuminate\Http\JsonResponse;

final class ReportsController
{
    public function invoices(InvoiceFilterRequest $request, CustomerDirectory $customers, ListInvoices $list): JsonResponse
    {
        return new JsonResponse($list->handle($request->filter($customers), $request->integer('page', 1)));
    }

    public function invoice(string $invoice, ShowInvoice $show): JsonResponse
    {
        return new JsonResponse(['data' => $show->handle($invoice)]);
    }

    public function debts(DebtsRequest $request, ListDebts $list): JsonResponse
    {
        return new JsonResponse($list->handle(
            $request->integer('seller_id') ?: null,
            $request->validated('search'),
            $request->boolean('only_overdue'),
            $request->integer('page', 1),
        ));
    }

    public function map(InvoiceFilterRequest $request, CustomerDirectory $customers, ShowMap $show): JsonResponse
    {
        return new JsonResponse(['data' => $show->handle($request->filter($customers))]);
    }
}
