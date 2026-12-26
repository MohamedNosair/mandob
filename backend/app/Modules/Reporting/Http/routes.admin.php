<?php

declare(strict_types=1);

use App\Modules\Reporting\Http\Controllers\ReportsController;
use Illuminate\Support\Facades\Route;

Route::controller(ReportsController::class)->group(function (): void {
    Route::get('invoices', 'invoices')->name('admin.invoices.index');
    Route::get('invoices/{invoice}', 'invoice')->name('admin.invoices.show');
    Route::get('debts', 'debts')->name('admin.debts');
    Route::get('map', 'map')->name('admin.map');
});
