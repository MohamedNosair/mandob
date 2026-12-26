<?php

declare(strict_types=1);

use App\Modules\Tenancy\Http\Controllers\CompaniesController;
use Illuminate\Support\Facades\Route;

Route::controller(CompaniesController::class)->prefix('companies')->whereNumber('company')->group(function (): void {
    Route::get('/', 'index')->name('platform.companies.index');
    Route::post('/', 'store')->name('platform.companies.store');
    Route::put('{company}/status', 'setStatus')->name('platform.companies.status');
    Route::post('{company}/renewals', 'renew')->name('platform.companies.renew');
});
