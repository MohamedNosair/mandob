<?php

declare(strict_types=1);

namespace App\Modules\Stock\Infrastructure\Models;

use App\Shared\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property int $seller_id
 * @property string $business_date
 * @property string $status
 * @property string|null $notes
 * @property int|null $closed_by
 * @property string|null $cash_expected
 * @property string|null $cash_received
 * @property string|null $settlement_notes
 */
#[Fillable(['seller_id', 'business_date', 'assigned_by', 'assigned_at', 'notes'])]
final class StockAssignment extends Model
{
    use BelongsToTenant;

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['cash_expected' => 'decimal:2', 'cash_received' => 'decimal:2', 'assigned_at' => 'datetime', 'closed_at' => 'datetime'];
    }
}
