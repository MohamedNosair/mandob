<?php

declare(strict_types=1);

namespace App\Modules\Customers\Infrastructure\Models;

use App\Shared\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property string $name
 */
#[Fillable(['name'])]
final class Area extends Model
{
    use BelongsToTenant;
}
