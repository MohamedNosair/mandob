<?php

declare(strict_types=1);

namespace App\Modules\Media\Application\Data;

use App\Modules\Media\Domain\PhotoFile;

final readonly class StoredPhoto
{
    public function __construct(
        public int $id,
        public string $disk,
        public string $objectKey,
        public PhotoFile $file,
        public bool $isUploaded,
    ) {}
}
