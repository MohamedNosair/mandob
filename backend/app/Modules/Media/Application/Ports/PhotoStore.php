<?php

declare(strict_types=1);

namespace App\Modules\Media\Application\Ports;

use App\Modules\Media\Application\Contracts\SubmittedPhoto;
use App\Modules\Media\Application\Data\StoredPhoto;

interface PhotoStore
{
    public function find(int $invoiceId, string $photoUuid): ?StoredPhoto;

    /** Null when the invoice already has another photo of this type. */
    public function findOrAdd(int $invoiceId, SubmittedPhoto $photo, string $disk): ?StoredPhoto;

    public function markUploaded(int $photoId): void;
}
