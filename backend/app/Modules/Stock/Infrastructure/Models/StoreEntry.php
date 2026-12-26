<?php

declare(strict_types=1);

namespace App\Modules\Stock\Infrastructure\Models;

use App\Shared\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use LogicException;

/** Goods that reached the store, or what a count found more or less. What sellers take and bring back is in the custody ledger. */
#[Fillable(['product_id', 'quantity', 'created_by'])]
final class StoreEntry extends Model
{
    use BelongsToTenant;

    public const UPDATED_AT = null;

    /** Append-only, like the custody ledger: a mistake is corrected by another entry. */
    protected static function booted(): void
    {
        $refuse = static fn () => throw new LogicException('Store entries cannot be changed or deleted.');

        self::updating($refuse);
        self::deleting($refuse);
    }
}
