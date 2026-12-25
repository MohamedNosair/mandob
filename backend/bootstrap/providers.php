<?php

declare(strict_types=1);
use App\Modules\Catalog\CatalogServiceProvider;
use App\Modules\Customers\CustomersServiceProvider;
use App\Modules\Geo\GeoServiceProvider;
use App\Modules\Identity\IdentityServiceProvider;
use App\Modules\Invoicing\InvoicingServiceProvider;
use App\Modules\Media\MediaServiceProvider;
use App\Modules\Payments\PaymentsServiceProvider;
use App\Modules\Reporting\ReportingServiceProvider;
use App\Modules\Stock\StockServiceProvider;
use App\Modules\Sync\SyncServiceProvider;
use App\Modules\Tenancy\TenancyServiceProvider;
use App\Providers\AppServiceProvider;

return [
    AppServiceProvider::class,
    TenancyServiceProvider::class,
    IdentityServiceProvider::class,
    CatalogServiceProvider::class,
    CustomersServiceProvider::class,
    InvoicingServiceProvider::class,
    PaymentsServiceProvider::class,
    StockServiceProvider::class,
    GeoServiceProvider::class,
    SyncServiceProvider::class,
    MediaServiceProvider::class,
    ReportingServiceProvider::class,
];
