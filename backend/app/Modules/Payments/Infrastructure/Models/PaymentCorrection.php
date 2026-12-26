<?php

declare(strict_types=1);

namespace App\Modules\Payments\Infrastructure\Models;

use App\Shared\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * Append only, like the payment it corrects.
 *
 * @property int $id
 * @property string $amount_change
 * @property string $excess_change
 * @property string $reason
 * @property int $corrected_by
 * @property Carbon $created_at
 */
#[Fillable(['payment_id', 'amount_change', 'excess_change', 'reason', 'corrected_by'])]
final class PaymentCorrection extends Model
{
    use BelongsToTenant;

    public const UPDATED_AT = null;

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['amount_change' => 'decimal:2', 'excess_change' => 'decimal:2'];
    }
}
