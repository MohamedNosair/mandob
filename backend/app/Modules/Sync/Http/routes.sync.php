<?php

declare(strict_types=1);

use App\Modules\Sync\Http\Controllers\PhotoUploadController;
use App\Modules\Sync\Http\Controllers\SyncInvoicesController;
use App\Modules\Sync\Http\Controllers\SyncPaymentsController;
use App\Modules\Sync\Http\Middleware\EnsurePhotosAreOn;
use Illuminate\Support\Facades\Route;

Route::post('sync/invoices', SyncInvoicesController::class)->middleware('throttle:sync')->name('sync.invoices');
Route::post('sync/payments', SyncPaymentsController::class)->middleware('throttle:sync')->name('sync.payments');

Route::controller(PhotoUploadController::class)
    ->prefix('sync/invoices/{invoice}/photos/{photo}')
    ->whereUuid(['invoice', 'photo'])
    ->middleware([EnsurePhotosAreOn::class, 'throttle:sync-photos'])
    ->group(function (): void {
        Route::post('upload-url', 'store')->name('sync.photos.upload-url');
        Route::post('complete', 'complete')->name('sync.photos.complete');
    });
