<?php

declare(strict_types=1);

use App\Modules\Identity\Http\Controllers\LogOutController;
use Illuminate\Support\Facades\Route;

// Open to a deactivated seller too, so he can hand the phone over.
Route::post('auth/logout', LogOutController::class)->name('auth.logout');
