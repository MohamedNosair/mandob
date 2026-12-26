<?php

declare(strict_types=1);

namespace App\Modules\Customers\Infrastructure\Models;

use App\Shared\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property int $area_id
 * @property string $name
 * @property string|null $phone
 * @property string|null $address
 * @property bool $is_active
 * @property string|null $uuid
 * @property bool $needs_review
 */
#[Fillable(['area_id', 'name', 'phone', 'address', 'is_active'])]
final class Customer extends Model
{
    use BelongsToTenant;

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['is_active' => 'boolean', 'needs_review' => 'boolean'];
    }
}
