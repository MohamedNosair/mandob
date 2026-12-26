<?php

declare(strict_types=1);

namespace App\Modules\Sync;

use App\Modules\Sync\Application\Ports\SyncLog;
use App\Modules\Sync\Infrastructure\EloquentSyncLog;
use App\Shared\Providers\ModuleServiceProvider;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;

final class SyncServiceProvider extends ModuleServiceProvider
{
    /** @var array<class-string, class-string> */
    public array $bindings = [SyncLog::class => EloquentSyncLog::class];

    public function boot(): void
    {
        parent::boot();

        // The bearer token is per device.
        RateLimiter::for('sync', fn (Request $request): Limit => Limit::perMinute((int) config('sync.requests_per_minute'))
            ->by(hash('sha256', (string) $request->bearerToken())));
    }
}
