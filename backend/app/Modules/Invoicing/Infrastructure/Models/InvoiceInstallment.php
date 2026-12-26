<?php

declare(strict_types=1);

namespace App\Modules\Invoicing\Infrastructure\Models;

use App\Shared\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * @property string $uuid
 * @property int $sequence
 * @property string $due_date
 * @property string $amount
 */
#[Fillable(['uuid', 'sequence', 'due_date', 'amount'])]
final class InvoiceInstallment extends Model
{
    use BelongsToTenant;

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['amount' => 'decimal:2'];
    }
}
