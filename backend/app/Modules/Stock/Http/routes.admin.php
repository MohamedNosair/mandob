<?php

declare(strict_types=1);

use App\Modules\Stock\Http\Controllers\CustodiesController;
use Illuminate\Support\Facades\Route;

Route::controller(CustodiesController::class)->prefix('custodies')->whereNumber('custody')->group(function (): void {
    Route::get('/', 'index')->name('admin.custodies.index');
    Route::post('/', 'store')->name('admin.custodies.store');
    Route::get('{custody}', 'show')->name('admin.custodies.show');
    Route::put('{custody}/items', 'correct')->name('admin.custodies.correct');
    Route::post('{custody}/settlement', 'settle')->name('admin.custodies.settle');
});

Route::get('sellers/{seller}/custodies', [CustodiesController::class, 'ofSeller'])->whereNumber('seller')->name('admin.sellers.custodies');
