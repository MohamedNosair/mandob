<?php

declare(strict_types=1);

namespace App\Modules\Invoicing;

use App\Modules\Invoicing\Application\Contracts\Debts;
use App\Modules\Invoicing\Application\Contracts\InvoiceBalances;
use App\Modules\Invoicing\Application\Contracts\InvoiceBook;
use App\Modules\Invoicing\Application\Contracts\InvoiceIntake;
use App\Modules\Invoicing\Application\Contracts\RefusedInvoices;
use App\Modules\Invoicing\Application\Contracts\SellerInvoices;
use App\Modules\Invoicing\Application\Ports\Collectors;
use App\Modules\Invoicing\Application\Ports\InvoiceEditor;
use App\Modules\Invoicing\Application\Ports\InvoiceStore;
use App\Modules\Invoicing\Application\UseCases\IngestInvoice;
use App\Modules\Invoicing\Infrastructure\EloquentCollectors;
use App\Modules\Invoicing\Infrastructure\EloquentDebts;
use App\Modules\Invoicing\Infrastructure\EloquentInvoiceBalances;
use App\Modules\Invoicing\Infrastructure\EloquentInvoiceBook;
use App\Modules\Invoicing\Infrastructure\EloquentInvoiceEditor;
use App\Modules\Invoicing\Infrastructure\EloquentInvoiceStore;
use App\Modules\Invoicing\Infrastructure\EloquentRefusedInvoices;
use App\Modules\Invoicing\Infrastructure\EloquentSellerInvoices;
use App\Shared\Providers\ModuleServiceProvider;

final class InvoicingServiceProvider extends ModuleServiceProvider
{
    /** @var array<class-string, class-string> */
    public array $bindings = [
        Collectors::class => EloquentCollectors::class,
        Debts::class => EloquentDebts::class,
        InvoiceBalances::class => EloquentInvoiceBalances::class,
        InvoiceBook::class => EloquentInvoiceBook::class,
        InvoiceEditor::class => EloquentInvoiceEditor::class,
        InvoiceIntake::class => IngestInvoice::class,
        InvoiceStore::class => EloquentInvoiceStore::class,
        RefusedInvoices::class => EloquentRefusedInvoices::class,
        SellerInvoices::class => EloquentSellerInvoices::class,
    ];
}
