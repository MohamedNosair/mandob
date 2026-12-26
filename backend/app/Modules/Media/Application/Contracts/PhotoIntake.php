<?php

declare(strict_types=1);

namespace App\Modules\Media\Application\Contracts;

use App\Modules\Identity\Application\Contracts\SellerDevice;

/** Takes invoice photos in two steps: the device asks where to upload, uploads, then asks to have the file checked. */
interface PhotoIntake
{
    /** Safe to repeat. Null when the photo is already stored, so nothing has to be sent. */
    public function requestUpload(SellerDevice $device, SubmittedPhoto $photo): ?UploadTicket;

    /** Safe to repeat. Accepts the photo only when the stored file is exactly the announced one. */
    public function complete(SellerDevice $device, string $invoiceUuid, string $photoUuid): void;
}
