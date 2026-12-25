<?php

declare(strict_types=1);

use App\Modules\Identity\Http\Controllers\LogInController;
use Illuminate\Support\Facades\Route;

Route::post('auth/login', LogInController::class)->middleware('throttle:login')->name('auth.login');
