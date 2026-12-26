<?php

declare(strict_types=1);

use App\Modules\Payments\Http\Controllers\CollectController;
use Illuminate\Support\Facades\Route;

Route::post('invoices/{invoice}/payments', CollectController::class)->name('admin.invoices.collect');
