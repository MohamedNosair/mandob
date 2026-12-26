<?php

declare(strict_types=1);

namespace App\Modules\Tenancy\Infrastructure\Models;

use App\Shared\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $amount
 * @property string|null $previous_ends_on
 * @property string $ends_on
 * @property Carbon $created_at
 */
#[Fillable(['amount', 'previous_ends_on', 'ends_on', 'recorded_by'])]
final class SubscriptionRenewal extends Model
{
    use BelongsToTenant;

    public const UPDATED_AT = null;

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['amount' => 'decimal:2'];
    }
}
