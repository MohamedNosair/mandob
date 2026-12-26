<?php

declare(strict_types=1);

use App\Modules\Stock\Http\Controllers\CustodiesController;
use Illuminate\Support\Facades\Route;

Route::controller(CustodiesController::class)->prefix('custodies')->group(function (): void {
    Route::get('/', 'index')->name('admin.custodies.index');
    Route::post('/', 'store')->name('admin.custodies.store');
});
