<?php

declare(strict_types=1);

use App\Modules\Payments\Http\Controllers\CollectController;
use App\Modules\Payments\Http\Controllers\CorrectCollectionController;
use Illuminate\Support\Facades\Route;

Route::post('invoices/{invoice}/payments', CollectController::class)->name('admin.invoices.collect');
Route::post('invoices/{invoice}/payments/{payment}/corrections', CorrectCollectionController::class)->name('admin.invoices.correct-payment');
