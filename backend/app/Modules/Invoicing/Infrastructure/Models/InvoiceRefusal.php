<?php

declare(strict_types=1);

namespace App\Modules\Invoicing\Infrastructure\Models;

use App\Shared\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\WithoutTimestamps;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * @property string $invoice_uuid
 * @property array<string, mixed> $data
 * @property list<string> $errors
 * @property Carbon $refused_at
 */
#[Fillable(['invoice_uuid', 'seller_id', 'device_id', 'data', 'errors', 'refused_at'])]
#[WithoutTimestamps]
final class InvoiceRefusal extends Model
{
    use BelongsToTenant;

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['data' => 'array', 'errors' => 'array', 'refused_at' => 'datetime'];
    }
}
