<?php

declare(strict_types=1);

namespace App\Modules\Identity;

use App\Modules\Identity\Application\Contracts\CurrentSellerDevice;
use App\Modules\Identity\Application\Contracts\SellerDirectory;
use App\Modules\Identity\Application\Ports\Accounts;
use App\Modules\Identity\Application\Ports\CompanyPeople;
use App\Modules\Identity\Application\Ports\Devices;
use App\Modules\Identity\Application\Ports\PlatformAccounts;
use App\Modules\Identity\Application\Ports\SecondFactors;
use App\Modules\Identity\Application\Ports\Sellers;
use App\Modules\Identity\Console\CreateAdmin;
use App\Modules\Identity\Console\ResetSecondFactor;
use App\Modules\Identity\Console\SaveSuperAdmin;
use App\Modules\Identity\Domain\PhoneNumber;
use App\Modules\Identity\Infrastructure\Accounts\EloquentAccounts;
use App\Modules\Identity\Infrastructure\Accounts\EloquentCompanyPeople;
use App\Modules\Identity\Infrastructure\Accounts\EloquentSellerDirectory;
use App\Modules\Identity\Infrastructure\Accounts\EloquentSellers;
use App\Modules\Identity\Infrastructure\Devices\EloquentDevices;
use App\Modules\Identity\Infrastructure\Devices\TokenSellerDevice;
use App\Modules\Identity\Infrastructure\Models\PersonalAccessToken;
use App\Modules\Identity\Infrastructure\SecondFactor\EloquentSecondFactors;
use App\Shared\Providers\ModuleServiceProvider;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Laravel\Sanctum\Sanctum;

final class IdentityServiceProvider extends ModuleServiceProvider
{
    /** @var array<class-string, class-string> */
    public array $bindings = [
        CurrentSellerDevice::class => TokenSellerDevice::class,
        Accounts::class => EloquentAccounts::class,
        CompanyPeople::class => EloquentCompanyPeople::class,
        PlatformAccounts::class => EloquentAccounts::class,
        Devices::class => EloquentDevices::class,
        SecondFactors::class => EloquentSecondFactors::class,
        SellerDirectory::class => EloquentSellerDirectory::class,
        Sellers::class => EloquentSellers::class,
    ];

    public function boot(): void
    {
        parent::boot();

        $this->commands([CreateAdmin::class, ResetSecondFactor::class, SaveSuperAdmin::class]);
        Sanctum::usePersonalAccessTokenModel(PersonalAccessToken::class);
        RateLimiter::for('login', $this->loginLimits(...));
        RateLimiter::for('password-change', fn (Request $request): Limit => Limit::perMinute(config('identity.password_change_attempts'))
            ->by('user:'.$request->user()?->getAuthIdentifier()));
    }

    /**
     * The limiter runs before validation, so the phone is normalized here too: otherwise writing
     * the same number in another format would open a fresh set of attempts.
     *
     * @return list<Limit>
     */
    private function loginLimits(Request $request): array
    {
        $input = $request->input('phone');
        $typed = is_string($input) ? $input : '';
        $phone = PhoneNumber::tryFrom($typed, config('identity.default_country_code'));

        return [
            Limit::perMinute(config('identity.login_attempts.per_phone'))->by('phone:'.($phone === null ? $typed : $phone->e164)),
            Limit::perMinute(config('identity.login_attempts.per_ip'))->by('ip:'.$request->ip()),
        ];
    }
}
