<?php

declare(strict_types=1);

namespace App\Modules\Media\Infrastructure;

use App\Modules\Media\Application\Contracts\InvoicePhotos;
use App\Modules\Media\Application\Ports\ObjectStorage;
use App\Modules\Media\Infrastructure\Models\InvoicePhoto;

final readonly class EloquentInvoicePhotos implements InvoicePhotos
{
    public function __construct(private ObjectStorage $storage) {}

    public function counts(array $invoiceIds): array
    {
        return InvoicePhoto::query()
            ->whereIn('invoice_id', $invoiceIds)
            ->whereNotNull('uploaded_at')
            ->groupBy('invoice_id')
            ->selectRaw('invoice_id, COUNT(*) AS photos')
            ->toBase()
            ->pluck('photos', 'invoice_id')
            ->map(fn (mixed $count): int => (int) $count)
            ->all();
    }

    public function of(int $invoiceId): array
    {
        return array_values(InvoicePhoto::query()->where('invoice_id', $invoiceId)->whereNotNull('uploaded_at')->orderBy('type')->get()
            ->map(fn (InvoicePhoto $photo): array => [
                'type' => $photo->type->value,
                'url' => $this->storage->viewUrl($photo->storage_disk, $photo->object_key),
                'captured_at' => $photo->captured_at->format(DATE_ATOM),
            ])
            ->all());
    }
}
