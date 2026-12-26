<?php

declare(strict_types=1);

namespace App\Modules\Geo\Application\Contracts;

use DateTimeImmutable;

/** What the device reported. Coordinates are null when it had none. */
final readonly class LocationFix
{
    public function __construct(
        public string $status,
        public ?float $latitude = null,
        public ?float $longitude = null,
        public ?float $accuracyM = null,
        public ?DateTimeImmutable $capturedAt = null,
    ) {}
}
