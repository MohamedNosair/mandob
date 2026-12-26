<?php

declare(strict_types=1);

namespace App\Modules\Geo\Domain;

enum LocationStatus: string
{
    case Captured = 'captured';
    case LowAccuracy = 'low_accuracy';
    case Unavailable = 'unavailable';
    case PermissionDenied = 'permission_denied';
    case Timeout = 'timeout';

    public function hasCoordinates(): bool
    {
        return $this === self::Captured || $this === self::LowAccuracy;
    }

    /** The server applies the accuracy limit itself, so an old app version cannot loosen it. */
    public function judgedBy(float $accuracyM, float $maxAccuracyM): self
    {
        if (! $this->hasCoordinates()) {
            return $this;
        }

        return $accuracyM > $maxAccuracyM ? self::LowAccuracy : self::Captured;
    }
}
