<?php

declare(strict_types=1);

namespace App\Modules\Invoicing;

use App\Modules\Invoicing\Application\Contracts\InvoiceBalances;
use App\Modules\Invoicing\Application\Contracts\InvoiceIntake;
use App\Modules\Invoicing\Application\Contracts\SellerInvoices;
use App\Modules\Invoicing\Application\Ports\InvoiceStore;
use App\Modules\Invoicing\Application\UseCases\IngestInvoice;
use App\Modules\Invoicing\Infrastructure\EloquentInvoiceBalances;
use App\Modules\Invoicing\Infrastructure\EloquentInvoiceStore;
use App\Modules\Invoicing\Infrastructure\EloquentSellerInvoices;
use App\Shared\Providers\ModuleServiceProvider;

final class InvoicingServiceProvider extends ModuleServiceProvider
{
    /** @var array<class-string, class-string> */
    public array $bindings = [
        InvoiceBalances::class => EloquentInvoiceBalances::class,
        InvoiceIntake::class => IngestInvoice::class,
        InvoiceStore::class => EloquentInvoiceStore::class,
        SellerInvoices::class => EloquentSellerInvoices::class,
    ];
}
