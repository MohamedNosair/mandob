<?php

declare(strict_types=1);

namespace App\Modules\Invoicing\Infrastructure\Models;

use App\Shared\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\WithoutTimestamps;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * @property string $reason
 * @property list<array<string, int>>|null $details
 * @property Carbon|null $reviewed_at
 * @property int|null $reviewed_by
 */
#[Fillable(['reason', 'details', 'created_at'])]
#[WithoutTimestamps]
final class InvoiceReviewFlag extends Model
{
    use BelongsToTenant;

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['details' => 'array', 'created_at' => 'datetime', 'reviewed_at' => 'datetime'];
    }
}
