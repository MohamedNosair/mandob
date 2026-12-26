<?php

declare(strict_types=1);

use App\Modules\Sync\Http\Controllers\ShowRouteDataController;
use Illuminate\Support\Facades\Route;

Route::get('route-data', ShowRouteDataController::class)->middleware('throttle:sync')->name('route-data.show');
