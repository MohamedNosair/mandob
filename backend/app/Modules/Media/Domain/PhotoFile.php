<?php

declare(strict_types=1);

namespace App\Modules\Media\Domain;

/** What the device says about a photo it took, before the file itself arrives. */
final readonly class PhotoFile
{
    /** File extensions by the formats the seller app produces. */
    public const array FORMATS = ['image/webp' => 'webp', 'image/jpeg' => 'jpg'];

    public function __construct(
        public string $mime,
        public int $sizeBytes,
        public int $width,
        public int $height,
        public string $sha256,
    ) {}

    public function extension(): string
    {
        return self::FORMATS[$this->mime];
    }

    /** True only for exactly the announced picture: same bytes, and really an image of that format and size. */
    public function matches(string $contents): bool
    {
        if (strlen($contents) !== $this->sizeBytes || ! hash_equals($this->sha256, hash('sha256', $contents))) {
            return false;
        }

        $image = @getimagesizefromstring($contents); // Warns on bytes that are no image, which false already says.

        return $image !== false && [$image['mime'], $image[0], $image[1]] === [$this->mime, $this->width, $this->height];
    }
}
