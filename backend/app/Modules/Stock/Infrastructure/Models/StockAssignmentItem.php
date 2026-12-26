<?php

declare(strict_types=1);

namespace App\Modules\Stock\Infrastructure\Models;

use App\Shared\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/** What was handed over, and at the end of the day what came back. The ledger holds everything in between. */
#[Fillable(['assignment_id', 'product_id', 'quantity_assigned'])]
final class StockAssignmentItem extends Model
{
    use BelongsToTenant;
}
