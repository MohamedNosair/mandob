<?php

declare(strict_types=1);

namespace App\Modules\Geo\Infrastructure;

use App\Modules\Geo\Application\Contracts\InvoiceLocations;
use App\Modules\Geo\Application\Contracts\LocationFix;
use App\Modules\Geo\Domain\LocationStatus;
use App\Modules\Geo\Infrastructure\Models\InvoiceLocation;

final class EloquentInvoiceLocations implements InvoiceLocations
{
    public function record(int $invoiceId, LocationFix $fix): void
    {
        $status = LocationStatus::from($fix->status)->judgedBy((float) $fix->accuracyM, (float) config('geo.max_accuracy_m'));
        $location = ['invoice_id' => $invoiceId, 'status' => $status->value];

        if ($status->hasCoordinates()) {
            $location += [
                'latitude' => $fix->latitude,
                'longitude' => $fix->longitude,
                'accuracy_m' => $fix->accuracyM,
                'captured_at' => $fix->capturedAt,
            ];
        }

        InvoiceLocation::query()->create($location);
    }
}
