<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Infrastructure\Models;

use App\Shared\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property string|null $sku
 * @property string $name
 * @property string $unit_price
 * @property bool $is_active
 * @property string|null $restock_at
 */
#[Fillable(['sku', 'name', 'unit_price', 'is_active', 'restock_at'])]
final class Product extends Model
{
    use BelongsToTenant;

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['unit_price' => 'decimal:2', 'is_active' => 'boolean', 'restock_at' => 'decimal:3'];
    }
}
