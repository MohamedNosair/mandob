<?php

declare(strict_types=1);

namespace App\Modules\Sync\Application\Data;

enum SyncStatus: string
{
    case Created = 'created';
    case Duplicate = 'duplicate';
    case Rejected = 'rejected';

    /** The server failed on this one. The device keeps it and sends it again. */
    case Retry = 'retry';
}
