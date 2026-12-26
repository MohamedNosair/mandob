<?php

declare(strict_types=1);

namespace App\Modules\Stock\Infrastructure\Models;

use App\Shared\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\WithoutTimestamps;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use LogicException;

/**
 * @property int $id
 * @property int $product_id
 * @property string $type
 * @property string $quantity
 * @property int|null $created_by
 * @property Carbon $created_at
 */
#[Fillable(['seller_id', 'product_id', 'assignment_id', 'invoice_id', 'type', 'quantity', 'occurred_at', 'created_at', 'created_by'])]
#[WithoutTimestamps]
final class StockMovement extends Model
{
    use BelongsToTenant;

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['quantity' => 'decimal:3', 'occurred_at' => 'datetime', 'created_at' => 'datetime'];
    }

    /** The ledger is append-only: a mistake is corrected by another movement. */
    protected static function booted(): void
    {
        $refuse = static fn () => throw new LogicException('Stock movements cannot be changed or deleted.');

        self::updating($refuse);
        self::deleting($refuse);
    }
}
