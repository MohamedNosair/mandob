<?php

declare(strict_types=1);

namespace App\Modules\Sync\Infrastructure\Models;

use App\Shared\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\WithoutTimestamps;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 */
#[Fillable(['device_id', 'received_count', 'created_count', 'duplicate_count', 'rejected_count', 'created_at'])]
#[WithoutTimestamps]
final class SyncBatch extends Model
{
    use BelongsToTenant;

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['created_at' => 'datetime'];
    }
}
