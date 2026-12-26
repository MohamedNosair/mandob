<?php

declare(strict_types=1);

namespace App\Modules\Stock;

use App\Modules\Stock\Application\Contracts\StockLedger;
use App\Modules\Stock\Application\Ports\Custodies;
use App\Modules\Stock\Application\Ports\Store;
use App\Modules\Stock\Infrastructure\EloquentCustodies;
use App\Modules\Stock\Infrastructure\EloquentStockLedger;
use App\Modules\Stock\Infrastructure\EloquentStore;
use App\Shared\Providers\ModuleServiceProvider;

final class StockServiceProvider extends ModuleServiceProvider
{
    /** @var array<class-string, class-string> */
    public array $bindings = [StockLedger::class => EloquentStockLedger::class, Custodies::class => EloquentCustodies::class, Store::class => EloquentStore::class];
}
