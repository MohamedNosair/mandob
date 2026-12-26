<?php

declare(strict_types=1);

use App\Modules\Catalog\Http\Controllers\ProductsController;
use Illuminate\Support\Facades\Route;

Route::controller(ProductsController::class)->prefix('products')->whereNumber('product')->group(function (): void {
    Route::get('/', 'index')->name('admin.products.index');
    Route::post('/', 'store')->name('admin.products.store');
    Route::put('{product}', 'update')->name('admin.products.update');
});
