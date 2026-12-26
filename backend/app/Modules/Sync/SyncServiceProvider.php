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

        RateLimiter::for('sync', fn (Request $request): Limit => $this->perDevice($request, 'sync.requests_per_minute'));
        RateLimiter::for('sync-photos', fn (Request $request): Limit => $this->perDevice($request, 'media.requests_per_minute'));
    }

    /** The bearer token is per device. */
    private function perDevice(Request $request, string $limitKey): Limit
    {
        return Limit::perMinute((int) config($limitKey))->by(hash('sha256', (string) $request->bearerToken()));
    }
}
