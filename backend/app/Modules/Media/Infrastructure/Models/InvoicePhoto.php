<?php

declare(strict_types=1);

namespace App\Modules\Media\Infrastructure\Models;

use App\Modules\Media\Domain\PhotoType;
use App\Shared\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property PhotoType $type
 * @property string $storage_disk
 * @property string $object_key
 * @property string $mime
 * @property int $size_bytes
 * @property int $width
 * @property int $height
 * @property string $sha256
 * @property Carbon $captured_at
 * @property Carbon|null $uploaded_at
 */
#[Fillable(['uuid', 'invoice_id', 'type', 'storage_disk', 'object_key', 'mime', 'size_bytes', 'width', 'height', 'sha256', 'captured_at'])]
final class InvoicePhoto extends Model
{
    use BelongsToTenant;

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['type' => PhotoType::class, 'captured_at' => 'datetime', 'uploaded_at' => 'datetime'];
    }
}
