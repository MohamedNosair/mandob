<?php

declare(strict_types=1);

use App\Modules\Tenancy\Http\Controllers\ShowSubscriptionController;
use Illuminate\Support\Facades\Route;

Route::get('subscription', ShowSubscriptionController::class)->name('admin.subscription');
