<?php

declare(strict_types=1);

namespace App\Modules\Invoicing\Infrastructure\Models;

use App\Shared\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\WithoutTimestamps;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * @property int $from_id
 * @property int $to_id
 * @property int $moved_by
 * @property Carbon $moved_at
 */
#[Fillable(['invoice_id', 'from_id', 'to_id', 'moved_by', 'moved_at'])]
#[WithoutTimestamps]
final class InvoiceTransfer extends Model
{
    use BelongsToTenant;

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['moved_at' => 'datetime'];
    }
}
