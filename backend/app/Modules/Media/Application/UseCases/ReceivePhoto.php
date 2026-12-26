<?php

declare(strict_types=1);

namespace App\Modules\Media\Application\UseCases;

use App\Modules\Identity\Application\Contracts\SellerDevice;
use App\Modules\Invoicing\Application\Contracts\SellerInvoices;
use App\Modules\Media\Application\Contracts\PhotoIntake;
use App\Modules\Media\Application\Contracts\SubmittedPhoto;
use App\Modules\Media\Application\Contracts\UploadTicket;
use App\Modules\Media\Application\Ports\ObjectStorage;
use App\Modules\Media\Application\Ports\PhotoStore;
use App\Shared\Exceptions\BusinessRuleException;

final readonly class ReceivePhoto implements PhotoIntake
{
    public function __construct(
        private SellerInvoices $invoices,
        private PhotoStore $photos,
        private ObjectStorage $storage,
    ) {}

    public function requestUpload(SellerDevice $device, SubmittedPhoto $photo): ?UploadTicket
    {
        $invoiceId = $this->invoiceId($device, $photo->invoiceUuid);
        $stored = $this->photos->findOrAdd($invoiceId, $photo, $this->storage->disk())
            ?? throw BusinessRuleException::because('type', 'media.already_taken');

        // A stored photo is evidence of the sale: no new link, so it can no longer be replaced.
        return $stored->isUploaded ? null : $this->storage->uploadTicket($stored->objectKey, $stored->file->mime);
    }

    public function complete(SellerDevice $device, string $invoiceUuid, string $photoUuid): void
    {
        $photo = $this->photos->find($this->invoiceId($device, $invoiceUuid), $photoUuid)
            ?? throw BusinessRuleException::because('photo', 'media.unknown');

        if ($photo->isUploaded) {
            return;
        }

        $contents = $this->storage->read($photo->disk, $photo->objectKey, $photo->file->sizeBytes);

        if ($contents === null || ! $photo->file->matches($contents)) {
            throw BusinessRuleException::because('photo', 'media.not_received');
        }

        $this->photos->markUploaded($photo->id);
    }

    /** One answer for a missing invoice and another seller's, so neither can be probed. */
    private function invoiceId(SellerDevice $device, string $invoiceUuid): int
    {
        return $this->invoices->idOf($invoiceUuid, $device->sellerId)
            ?? throw BusinessRuleException::because('invoice', 'media.invoice');
    }
}
