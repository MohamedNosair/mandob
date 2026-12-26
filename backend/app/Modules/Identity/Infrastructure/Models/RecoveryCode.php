<?php

declare(strict_types=1);

namespace App\Modules\Identity\Infrastructure\Models;

use App\Shared\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['user_id', 'code_hash'])]
#[Hidden(['code_hash'])]
final class RecoveryCode extends Model
{
    use BelongsToTenant;

    public const UPDATED_AT = null;
}
