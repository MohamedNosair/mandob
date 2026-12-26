<?php

declare(strict_types=1);

use App\Modules\Invoicing\Http\Controllers\CorrectInvoiceController;
use App\Modules\Invoicing\Http\Controllers\InvoiceTransfersController;
use App\Modules\Invoicing\Http\Controllers\MergeCustomersController;
use App\Modules\Invoicing\Http\Controllers\ReviewInvoiceController;
use Illuminate\Support\Facades\Route;

Route::put('invoices/{invoice}', CorrectInvoiceController::class)->name('admin.invoices.correct');
Route::put('invoices/{invoice}/review', ReviewInvoiceController::class)->name('admin.invoices.review');
Route::post('customers/{customer}/merge', MergeCustomersController::class)->whereNumber('customer')->name('admin.customers.merge');
Route::get('sellers/{seller}/open-invoices', [InvoiceTransfersController::class, 'preview'])->whereNumber('seller')->name('admin.invoice-transfers.preview');
Route::post('invoice-transfers', [InvoiceTransfersController::class, 'store'])->name('admin.invoice-transfers.store');
