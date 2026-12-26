<?php

declare(strict_types=1);

namespace App\Modules\Media\Application\Contracts;

/** Where the device sends the file itself. */
final readonly class UploadTicket
{
    /** @param array<string, string> $headers to send with the PUT */
    public function __construct(public string $url, public array $headers) {}
}
