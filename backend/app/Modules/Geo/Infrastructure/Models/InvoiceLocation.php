<?php

declare(strict_types=1);

namespace App\Modules\Geo\Infrastructure\Models;

use App\Shared\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\WithoutTimestamps;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * @property int $invoice_id
 * @property string $status
 * @property float|null $latitude
 * @property float|null $longitude
 * @property float|null $accuracy_m
 * @property Carbon|null $captured_at
 */
#[Fillable(['invoice_id', 'status', 'latitude', 'longitude', 'accuracy_m', 'captured_at'])]
#[WithoutTimestamps]
final class InvoiceLocation extends Model
{
    use BelongsToTenant;

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['captured_at' => 'datetime', 'latitude' => 'float', 'longitude' => 'float', 'accuracy_m' => 'float'];
    }
}
