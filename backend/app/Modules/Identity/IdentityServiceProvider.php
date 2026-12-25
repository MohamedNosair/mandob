<?php

declare(strict_types=1);

namespace App\Modules\Identity;

use App\Modules\Identity\Infrastructure\Models\PersonalAccessToken;
use App\Shared\Providers\ModuleServiceProvider;
use Laravel\Sanctum\Sanctum;

final class IdentityServiceProvider extends ModuleServiceProvider
{
    public function boot(): void
    {
        parent::boot();

        Sanctum::usePersonalAccessTokenModel(PersonalAccessToken::class);
    }
}
