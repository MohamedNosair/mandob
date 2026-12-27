<?php

declare(strict_types=1);

use App\Modules\Identity\Http\Controllers\AddClientController;
use App\Modules\Identity\Http\Controllers\CompanyPeopleController;
use App\Modules\Identity\Http\Controllers\EnterCompanyController;
use App\Modules\Identity\Http\Controllers\LogOutController;
use Illuminate\Support\Facades\Route;

Route::get('people', [CompanyPeopleController::class, 'index'])->name('platform.people');
Route::post('companies', AddClientController::class)->name('platform.companies.store');
Route::post('companies/{company}/admins', [CompanyPeopleController::class, 'addAdmin'])->whereNumber('company')->name('platform.companies.add-admin');
Route::put('companies/{company}/admins/{admin}/selling', [CompanyPeopleController::class, 'letAdminSell'])->whereNumber(['company', 'admin'])->name('platform.companies.admin-selling');
Route::post('companies/{company}/entry', EnterCompanyController::class)->whereNumber('company')->name('platform.companies.enter');
// auth/logout is for whoever is inside a company, a super admin who entered one included.
Route::post('logout', LogOutController::class)->name('platform.logout');
