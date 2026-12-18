<?php

use App\Http\Controllers\Central\RegisterTenantController;
use Illuminate\Support\Facades\Route;

Route::view('/', 'welcome');

Route::name('central.')->group(function (): void {
    Route::get('register', [RegisterTenantController::class, 'create'])->name('register');
    // Each sign-up creates a database, so keep it slow enough to stop abuse.
    Route::post('register', [RegisterTenantController::class, 'store'])->middleware('throttle:5,60')->name('register.store');
    Route::get('register/done', [RegisterTenantController::class, 'registered'])->name('registered');
});
