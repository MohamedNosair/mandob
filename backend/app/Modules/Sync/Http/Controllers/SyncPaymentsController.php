<?php

declare(strict_types=1);

namespace App\Modules\Sync\Http\Controllers;

use App\Modules\Sync\Application\UseCases\SyncPayments;
use App\Modules\Sync\Http\Requests\SyncPaymentsRequest;
use App\Modules\Sync\Http\Resources\SyncResultResource;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

final class SyncPaymentsController
{
    public function __invoke(SyncPaymentsRequest $request, SyncPayments $syncPayments): AnonymousResourceCollection
    {
        return SyncResultResource::collection($syncPayments->handle($request->sellerDevice(), $request->entries()));
    }
}
