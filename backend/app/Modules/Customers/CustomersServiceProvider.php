<?php

declare(strict_types=1);

namespace App\Modules\Customers;

use App\Modules\Customers\Application\Contracts\CustomerDirectory;
use App\Modules\Customers\Infrastructure\EloquentCustomerDirectory;
use App\Shared\Providers\ModuleServiceProvider;

final class CustomersServiceProvider extends ModuleServiceProvider
{
    /** @var array<class-string, class-string> */
    public array $bindings = [CustomerDirectory::class => EloquentCustomerDirectory::class];
}
