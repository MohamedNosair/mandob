<?php

declare(strict_types=1);

use App\Modules\Sync\Http\Controllers\SyncInvoicesController;
use Illuminate\Support\Facades\Route;

Route::post('sync/invoices', SyncInvoicesController::class)->middleware('throttle:sync')->name('sync.invoices');
