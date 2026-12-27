<?php

declare(strict_types=1);

namespace App\Modules\Tenancy;

use App\Modules\Tenancy\Application\Contracts\NewCompanies;
use App\Modules\Tenancy\Application\Contracts\TenantDirectory;
use App\Modules\Tenancy\Application\Ports\Companies;
use App\Modules\Tenancy\Application\UseCases\AddCompany;
use App\Modules\Tenancy\Console\CreateCompany;
use App\Modules\Tenancy\Infrastructure\Directory\EloquentCompanies;
use App\Modules\Tenancy\Infrastructure\Directory\EloquentTenantDirectory;
use App\Shared\Providers\ModuleServiceProvider;

final class TenancyServiceProvider extends ModuleServiceProvider
{
    /** @var array<class-string, class-string> */
    public array $bindings = [
        Companies::class => EloquentCompanies::class,
        NewCompanies::class => AddCompany::class,
        TenantDirectory::class => EloquentTenantDirectory::class,
    ];

    public function boot(): void
    {
        parent::boot();

        $this->commands([CreateCompany::class]);
    }
}
