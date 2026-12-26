<?php

declare(strict_types=1);

namespace App\Modules\Invoicing\Infrastructure\Models;

use App\Shared\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\WithoutTimestamps;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * @property int $corrected_by
 * @property string $reason
 * @property array{customer_id: int, customer_name: string, payment_type: string, total_minor: int, paid_minor: int, items: list<array{product_id: int, product_name: string, quantity_milli: int, unit_price_minor: int}>, installments: list<array{due_date: string, amount_minor: int}>} $data
 * @property Carbon $corrected_at
 */
#[Fillable(['corrected_by', 'reason', 'data', 'corrected_at'])]
#[WithoutTimestamps]
final class InvoiceCorrection extends Model
{
    use BelongsToTenant;

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['data' => 'array', 'corrected_at' => 'datetime'];
    }
}
