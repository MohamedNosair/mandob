<?php

declare(strict_types=1);

namespace App\Modules\Invoicing\Infrastructure\Models;

use App\Shared\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\WithoutTimestamps;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $product_id
 * @property string $product_name
 * @property string $quantity
 * @property string $unit_price
 * @property string $line_total
 */
#[Fillable(['product_id', 'product_name', 'quantity', 'unit_price', 'line_total'])]
#[WithoutTimestamps]
final class InvoiceItem extends Model
{
    use BelongsToTenant;
}
