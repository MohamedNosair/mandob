<?php

declare(strict_types=1);

namespace App\Modules\Media\Infrastructure;

use App\Modules\Media\Application\Contracts\SubmittedPhoto;
use App\Modules\Media\Application\Data\StoredPhoto;
use App\Modules\Media\Application\Ports\PhotoStore;
use App\Modules\Media\Domain\PhotoFile;
use App\Modules\Media\Infrastructure\Models\InvoicePhoto;
use App\Shared\Database\Savepoint;
use App\Shared\Tenancy\TenantContext;
use Illuminate\Database\UniqueConstraintViolationException;

final readonly class EloquentPhotoStore implements PhotoStore
{
    public function __construct(private TenantContext $tenant) {}

    public function find(int $invoiceId, string $photoUuid): ?StoredPhoto
    {
        $photo = InvoicePhoto::query()->where(['invoice_id' => $invoiceId, 'uuid' => $photoUuid])->first();

        return $photo === null ? null : $this->describe($photo);
    }

    public function findOrAdd(int $invoiceId, SubmittedPhoto $photo, string $disk): ?StoredPhoto
    {
        $known = $this->find($invoiceId, $photo->uuid);

        if ($known !== null) {
            return $known;
        }

        try {
            return $this->describe(Savepoint::around(fn (): InvoicePhoto => $this->add($invoiceId, $photo, $disk)));
        } catch (UniqueConstraintViolationException) {
            // Either this same request ran twice at once, or the invoice has another photo of this type.
            return $this->find($invoiceId, $photo->uuid);
        }
    }

    public function markUploaded(int $photoId): void
    {
        InvoicePhoto::query()->whereKey($photoId)->whereNull('uploaded_at')->update(['uploaded_at' => now()]);
    }

    private function add(int $invoiceId, SubmittedPhoto $photo, string $disk): InvoicePhoto
    {
        return InvoicePhoto::query()->create([
            'uuid' => $photo->uuid,
            'invoice_id' => $invoiceId,
            'type' => $photo->type,
            'storage_disk' => $disk,
            // Always the same for a photo, so a repeated upload replaces the unfinished file instead of leaving it behind.
            'object_key' => "tenants/{$this->tenant->id()}/invoices/{$photo->invoiceUuid}/{$photo->uuid}.{$photo->file->extension()}",
            'mime' => $photo->file->mime,
            'size_bytes' => $photo->file->sizeBytes,
            'width' => $photo->file->width,
            'height' => $photo->file->height,
            'sha256' => $photo->file->sha256,
            'captured_at' => $photo->capturedAt,
        ]);
    }

    private function describe(InvoicePhoto $photo): StoredPhoto
    {
        return new StoredPhoto(
            $photo->id,
            $photo->storage_disk,
            $photo->object_key,
            new PhotoFile($photo->mime, $photo->size_bytes, $photo->width, $photo->height, $photo->sha256),
            $photo->uploaded_at !== null,
        );
    }
}
