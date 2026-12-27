<?php

declare(strict_types=1);

namespace App\Modules\Payments\Infrastructure\Models;

use App\Shared\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * Never changed after it is stored: a correction is a new record next to it.
 *
 * @property int $id
 * @property string $uuid
 * @property int $collected_by
 * @property string $amount
 * @property string $excess_amount
 * @property string $business_date
 * @property Carbon $collected_at
 */
#[Fillable(['uuid', 'invoice_id', 'collected_by', 'device_id', 'amount', 'excess_amount', 'business_date', 'collected_at', 'received_at'])]
final class Payment extends Model
{
    use BelongsToTenant;

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['amount' => 'decimal:2', 'excess_amount' => 'decimal:2', 'collected_at' => 'datetime', 'received_at' => 'datetime'];
    }

    /** @return HasMany<PaymentCorrection, $this> */
    public function corrections(): HasMany
    {
        return $this->hasMany(PaymentCorrection::class);
    }
}
