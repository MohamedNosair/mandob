<?php

declare(strict_types=1);

namespace App\Modules\Sync\Http\Controllers;

use App\Modules\Sync\Application\UseCases\SyncInvoices;
use App\Modules\Sync\Http\Requests\SyncInvoicesRequest;
use App\Modules\Sync\Http\Resources\SyncResultResource;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

final class SyncInvoicesController
{
    public function __invoke(SyncInvoicesRequest $request, SyncInvoices $syncInvoices): AnonymousResourceCollection
    {
        return SyncResultResource::collection($syncInvoices->handle($request->sellerDevice(), $request->entries()));
    }
}
