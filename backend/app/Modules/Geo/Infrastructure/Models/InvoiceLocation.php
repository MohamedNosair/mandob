<?php

declare(strict_types=1);

namespace App\Modules\Geo\Infrastructure\Models;

use App\Shared\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\WithoutTimestamps;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $invoice_id
 * @property string $status
 */
#[Fillable(['invoice_id', 'status', 'latitude', 'longitude', 'accuracy_m', 'captured_at'])]
#[WithoutTimestamps]
final class InvoiceLocation extends Model
{
    use BelongsToTenant;

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['captured_at' => 'datetime'];
    }
}
