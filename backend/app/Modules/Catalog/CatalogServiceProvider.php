<?php

declare(strict_types=1);

namespace App\Modules\Catalog;

use App\Modules\Catalog\Application\Contracts\ProductCatalog;
use App\Modules\Catalog\Infrastructure\EloquentProductCatalog;
use App\Shared\Providers\ModuleServiceProvider;

final class CatalogServiceProvider extends ModuleServiceProvider
{
    /** @var array<class-string, class-string> */
    public array $bindings = [ProductCatalog::class => EloquentProductCatalog::class];
}
