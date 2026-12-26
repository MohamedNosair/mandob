<?php

declare(strict_types=1);

use App\Modules\Identity\Http\Controllers\CompanyPeopleController;
use App\Modules\Identity\Http\Controllers\LogOutController;
use Illuminate\Support\Facades\Route;

Route::get('people', [CompanyPeopleController::class, 'index'])->name('platform.people');
Route::post('companies/{company}/admins', [CompanyPeopleController::class, 'addAdmin'])->whereNumber('company')->name('platform.companies.add-admin');
// auth/logout is for members of a company.
Route::post('logout', LogOutController::class)->name('platform.logout');
