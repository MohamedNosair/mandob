<?php

declare(strict_types=1);

namespace App\Modules\Geo;

use App\Modules\Geo\Application\Contracts\InvoiceLocations;
use App\Modules\Geo\Infrastructure\EloquentInvoiceLocations;
use App\Shared\Providers\ModuleServiceProvider;

final class GeoServiceProvider extends ModuleServiceProvider
{
    /** @var array<class-string, class-string> */
    public array $bindings = [InvoiceLocations::class => EloquentInvoiceLocations::class];
}
