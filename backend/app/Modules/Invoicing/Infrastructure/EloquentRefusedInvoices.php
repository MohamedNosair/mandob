<?php

declare(strict_types=1);

namespace App\Modules\Invoicing\Infrastructure;

use App\Modules\Identity\Application\Contracts\SellerDevice;
use App\Modules\Invoicing\Application\Contracts\RefusedInvoices;
use App\Modules\Invoicing\Application\Contracts\SubmittedInvoice;
use App\Modules\Invoicing\Application\InvoiceContents;
use App\Modules\Invoicing\Infrastructure\Models\InvoiceRefusal;
use Illuminate\Database\Eloquent\Collection;

final class EloquentRefusedInvoices implements RefusedInvoices
{
    /** Twice the largest invoice the app can make. Anything above did not come from it. */
    private const int MAX_BYTES = 65536;

    public function record(SellerDevice $device, string $uuid, array $payload, array $errors): void
    {
        $last = $this->refusals($device->sellerId, $uuid)->last();
        $isRepeated = $last !== null && $last->errors === $errors && InvoiceContents::areSame($last->data, $payload);

        if ($isRepeated || strlen(json_encode($payload, JSON_THROW_ON_ERROR)) > self::MAX_BYTES) {
            return;
        }

        InvoiceRefusal::query()->create([
            'invoice_uuid' => strtolower($uuid),
            'seller_id' => $device->sellerId,
            'device_id' => $device->deviceId,
            'data' => $payload,
            'errors' => $errors,
            'refused_at' => now(),
        ]);
    }

    public function hasOtherVersion(int $sellerId, SubmittedInvoice $invoice): bool
    {
        return $this->refusals($sellerId, $invoice->uuid)
            ->contains(fn (InvoiceRefusal $refusal): bool => ! InvoiceContents::areSame($refusal->data, $invoice->payload));
    }

    public function versionsOf(int $sellerId, string $uuid): array
    {
        return array_values($this->refusals($sellerId, $uuid)->map(fn (InvoiceRefusal $refusal): array => [
            'refused_at' => $refusal->refused_at->format(DATE_ATOM),
            'errors' => $refusal->errors,
            'data' => $refusal->data,
        ])->all());
    }

    /** @return Collection<int, InvoiceRefusal> */
    private function refusals(int $sellerId, string $uuid): Collection
    {
        return InvoiceRefusal::query()->where(['invoice_uuid' => strtolower($uuid), 'seller_id' => $sellerId])->orderBy('id')->get();
    }
}
