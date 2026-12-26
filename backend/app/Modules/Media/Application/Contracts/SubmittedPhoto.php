<?php

declare(strict_types=1);

namespace App\Modules\Media\Application\Contracts;

use App\Modules\Media\Domain\PhotoFile;
use App\Modules\Media\Domain\PhotoType;
use DateTimeImmutable;

final readonly class SubmittedPhoto
{
    public function __construct(
        public string $uuid,
        public string $invoiceUuid,
        public PhotoType $type,
        public PhotoFile $file,
        public DateTimeImmutable $capturedAt,
    ) {}

    /** @param array{uuid: string, invoice_uuid: string, type: string, mime: string, size_bytes: int, width: int, height: int, sha256: string, captured_at: string} $photo validated input */
    public static function fromArray(array $photo): self
    {
        return new self(
            $photo['uuid'],
            $photo['invoice_uuid'],
            PhotoType::from($photo['type']),
            new PhotoFile($photo['mime'], $photo['size_bytes'], $photo['width'], $photo['height'], $photo['sha256']),
            new DateTimeImmutable($photo['captured_at']),
        );
    }
}
