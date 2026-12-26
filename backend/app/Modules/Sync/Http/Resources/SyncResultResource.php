<?php

declare(strict_types=1);

namespace App\Modules\Sync\Http\Resources;

use App\Modules\Sync\Application\Data\SyncResult;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @property SyncResult $resource */
final class SyncResultResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $result = ['uuid' => $this->resource->uuid, 'status' => $this->resource->status->value];
        $invoice = $this->resource->invoice;

        if ($invoice !== null) {
            return $result + [
                'server_id' => $invoice->id,
                'customer_id' => $invoice->customerId,
                'invoice_number' => $invoice->invoiceNumber,
                'review_reasons' => $invoice->reviewReasons,
            ];
        }

        return $this->resource->errors === [] ? $result : $result + ['errors' => $this->resource->errors];
    }
}
