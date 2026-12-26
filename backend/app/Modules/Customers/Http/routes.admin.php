<?php

declare(strict_types=1);

use App\Modules\Customers\Http\Controllers\AreasController;
use App\Modules\Customers\Http\Controllers\CustomersController;
use Illuminate\Support\Facades\Route;

Route::controller(AreasController::class)->prefix('areas')->whereNumber('area')->group(function (): void {
    Route::get('/', 'index')->name('admin.areas.index');
    Route::post('/', 'store')->name('admin.areas.store');
    Route::put('{area}', 'update')->name('admin.areas.update');
});

Route::controller(CustomersController::class)->prefix('customers')->whereNumber('customer')->group(function (): void {
    Route::get('/', 'index')->name('admin.customers.index');
    Route::post('/', 'store')->name('admin.customers.store');
    Route::put('{customer}', 'update')->name('admin.customers.update');
});
