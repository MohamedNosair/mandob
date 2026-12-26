<?php

declare(strict_types=1);

namespace App\Modules\Identity\Infrastructure\Models;

use App\Shared\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * @property int $user_id
 * @property string $secret
 * @property Carbon|null $confirmed_at
 * @property int $last_step
 */
#[Fillable(['user_id', 'secret'])]
#[Hidden(['secret'])]
final class SecondFactor extends Model
{
    use BelongsToTenant;

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['secret' => 'encrypted', 'confirmed_at' => 'datetime', 'last_step' => 'integer'];
    }
}
