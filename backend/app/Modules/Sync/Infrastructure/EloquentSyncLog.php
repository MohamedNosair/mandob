<?php

declare(strict_types=1);

namespace App\Modules\Sync\Infrastructure;

use App\Modules\Sync\Application\Data\SyncResult;
use App\Modules\Sync\Application\Data\SyncStatus;
use App\Modules\Sync\Application\Ports\SyncLog;
use App\Modules\Sync\Infrastructure\Models\SyncBatch;

final class EloquentSyncLog implements SyncLog
{
    public function record(int $deviceId, array $results): void
    {
        $count = fn (SyncStatus $status): int => count(array_filter($results, fn (SyncResult $result): bool => $result->status === $status));

        SyncBatch::query()->create([
            'device_id' => $deviceId,
            'received_count' => count($results),
            'created_count' => $count(SyncStatus::Created),
            'duplicate_count' => $count(SyncStatus::Duplicate),
            'rejected_count' => $count(SyncStatus::Rejected),
            'created_at' => now(),
        ]);
    }
}
