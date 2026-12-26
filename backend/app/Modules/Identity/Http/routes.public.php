<?php

declare(strict_types=1);

use App\Modules\Identity\Http\Controllers\LogInAdminController;
use App\Modules\Identity\Http\Controllers\LogInController;
use App\Modules\Identity\Http\Controllers\LogInSuperAdminController;
use Illuminate\Support\Facades\Route;

Route::post('auth/login', LogInController::class)->middleware('throttle:login')->name('auth.login');
Route::post('auth/admin-login', LogInAdminController::class)->middleware('throttle:login')->name('auth.admin-login');
Route::post('auth/platform-login', LogInSuperAdminController::class)->middleware('throttle:login')->name('auth.platform-login');
