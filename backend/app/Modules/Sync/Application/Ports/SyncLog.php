<?php

declare(strict_types=1);

namespace App\Modules\Sync\Application\Ports;

use App\Modules\Sync\Application\Data\SyncResult;

interface SyncLog
{
    /** @param list<SyncResult> $results */
    public function record(int $deviceId, array $results): void;
}
