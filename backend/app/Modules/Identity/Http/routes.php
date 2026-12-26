<?php

declare(strict_types=1);

use App\Modules\Identity\Http\Controllers\ChangePasswordController;
use App\Modules\Identity\Http\Controllers\ShowMeController;
use Illuminate\Support\Facades\Route;

Route::get('me', ShowMeController::class)->name('me.show');
Route::put('me/password', ChangePasswordController::class)->middleware('throttle:password-change')->name('me.password.update');
