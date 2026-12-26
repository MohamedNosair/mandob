<?php

declare(strict_types=1);

use App\Modules\Identity\Http\Controllers\RevokeDeviceController;
use App\Modules\Identity\Http\Controllers\SecondFactorController;
use App\Modules\Identity\Http\Controllers\SellersController;
use Illuminate\Support\Facades\Route;

Route::controller(SellersController::class)->prefix('sellers')->whereNumber('seller')->group(function (): void {
    Route::get('/', 'index')->name('admin.sellers.index');
    Route::post('/', 'store')->name('admin.sellers.store');
    Route::put('{seller}', 'update')->name('admin.sellers.update');
    Route::put('{seller}/status', 'setStatus')->name('admin.sellers.status');
    Route::put('{seller}/password', 'resetPassword')->name('admin.sellers.password');
});

Route::controller(SecondFactorController::class)->prefix('second-factor')->group(function (): void {
    Route::get('/', 'show')->name('admin.second-factor.show');
    Route::middleware('throttle:password-change')->group(function (): void {
        Route::post('/', 'start')->name('admin.second-factor.start');
        Route::post('confirmation', 'confirm')->name('admin.second-factor.confirm');
        Route::post('removal', 'stop')->name('admin.second-factor.stop');
    });
});

Route::delete('devices/{device}', RevokeDeviceController::class)->whereNumber('device')->name('admin.devices.revoke');
