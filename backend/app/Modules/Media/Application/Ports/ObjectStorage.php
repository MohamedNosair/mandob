<?php

declare(strict_types=1);

namespace App\Modules\Media\Application\Ports;

use App\Modules\Media\Application\Contracts\UploadTicket;

interface ObjectStorage
{
    /** Recorded with each photo, so older files are still found after a move to another bucket. */
    public function disk(): string;

    public function uploadTicket(string $key, string $mime): UploadTicket;

    /** A link for a browser that stops working after a few minutes. */
    public function viewUrl(string $disk, string $key): string;

    /** Null when there is no such file, or when it is larger than the limit. */
    public function read(string $disk, string $key, int $maxBytes): ?string;
}
