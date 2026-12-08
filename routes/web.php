<?php

use App\Http\Controllers\Staff\AccountController;
use App\Http\Controllers\Staff\AdminController;
use App\Http\Controllers\Staff\DispatchController;
use App\Http\Controllers\Staff\FacilityController;
use App\Http\Controllers\Staff\MissingController;
use App\Http\Controllers\Staff\UnitController;
use App\Http\Controllers\Staff\StatusController;
use Illuminate\Support\Facades\Route;

// Staff only. Everything here has a session and CSRF protection.
Route::prefix('staff')->group(function () {
    Route::middleware('guest')->group(function () {
        Route::get('/login', [AccountController::class, 'showLogin'])->name('login');
        Route::post('/login', [AccountController::class, 'login'])->middleware('throttle:20,1');
    });

    // auth.session signs out other devices when a password changes.
    Route::middleware(['auth', 'auth.session'])->group(function () {
        Route::get('/', [StatusController::class, 'home'])->name('staff.home');
        Route::post('/status', [StatusController::class, 'report'])->middleware('throttle:30,1')->name('staff.status');
        Route::get('/password', [AccountController::class, 'showPassword'])->name('staff.password');
        Route::put('/password', [AccountController::class, 'updatePassword'])->middleware('throttle:6,1');
        Route::post('/logout', [AccountController::class, 'logout'])->name('staff.logout');

        Route::middleware('officer')->prefix('missing')->name('missing.')->group(function () {
            Route::get('/', [MissingController::class, 'index'])->name('index');
            Route::get('/new', [MissingController::class, 'create'])->name('create');
            Route::post('/', [MissingController::class, 'store'])->middleware('throttle:10,1')->name('store');
            Route::get('/{case}', [MissingController::class, 'show'])->whereNumber('case')->name('show');
            Route::post('/{case}/extend', [MissingController::class, 'extend'])->name('extend');
            Route::post('/{case}/close', [MissingController::class, 'close'])->name('close');
            Route::delete('/{case}/sightings/{sighting}', [MissingController::class, 'deleteSighting'])->name('sightings.destroy');
        });

        Route::middleware('dispatch')->prefix('dispatch')->name('dispatch.')->group(function () {
            Route::get('/', [DispatchController::class, 'board'])->name('board');
            Route::get('/new', [DispatchController::class, 'create'])->name('create');
            Route::post('/', [DispatchController::class, 'store'])->middleware('throttle:60,1')->name('store');
            Route::get('/incidents/{incident}', [DispatchController::class, 'show'])->whereNumber('incident')->name('show');
            Route::post('/incidents/{incident}/units/{unit}', [DispatchController::class, 'assign'])->name('assign');
            Route::post('/incidents/{incident}/destination', [DispatchController::class, 'destination'])->name('destination');
            Route::post('/incidents/{incident}/finish', [DispatchController::class, 'finish'])->name('finish');
            Route::post('/units/{unit}/advance', [DispatchController::class, 'advance'])->name('advance');
            Route::post('/units/{unit}/release', [DispatchController::class, 'release'])->name('release');
            Route::post('/units/{unit}/service', [DispatchController::class, 'outOfService'])->name('service');
            Route::get('/units', [DispatchController::class, 'units'])->name('units');
            Route::get('/times', [DispatchController::class, 'times'])->name('times');
        });

        Route::middleware('facility')->prefix('facility')->name('facility.')->group(function () {
            Route::get('/', [FacilityController::class, 'edit'])->name('edit');
            Route::put('/', [FacilityController::class, 'update'])->name('update');
            Route::post('/users', [FacilityController::class, 'addUser'])->middleware('throttle:10,1')->name('users.store');
            Route::post('/users/{user}/password', [FacilityController::class, 'resetUser'])->name('users.reset');
            Route::delete('/users/{user}', [FacilityController::class, 'removeUser'])->name('users.destroy');
        });

        Route::middleware('admin')->name('admin.')->group(function () {
            Route::get('/officers', [AdminController::class, 'officers'])->name('officers');
            Route::post('/officers', [AdminController::class, 'addOfficer'])->middleware('throttle:10,1')->name('officers.store');
            Route::get('/providers', [AdminController::class, 'providers'])->name('providers');
            Route::get('/providers/new', [AdminController::class, 'create'])->name('providers.create');
            Route::post('/providers', [AdminController::class, 'store'])->name('providers.store');
            Route::get('/providers/{provider}', [AdminController::class, 'edit'])->name('providers.edit');
            Route::put('/providers/{provider}', [AdminController::class, 'update'])->name('providers.update');
            Route::post('/providers/{provider}/verify', [AdminController::class, 'verify'])->name('providers.verify');
            Route::delete('/providers/{provider}/verify', [AdminController::class, 'unverify'])->name('providers.unverify');
            Route::post('/providers/{provider}/status', [AdminController::class, 'status'])->name('providers.status');
            Route::post('/providers/{provider}/users', [AdminController::class, 'addUser'])->name('users.store');
            Route::post('/users/{user}/password', [AdminController::class, 'resetUser'])->name('users.reset');
            Route::delete('/users/{user}', [AdminController::class, 'removeUser'])->name('users.destroy');
            Route::get('/units/new', [UnitController::class, 'create'])->name('units.create');
            Route::post('/units', [UnitController::class, 'store'])->name('units.store');
            Route::get('/units/{unit}', [UnitController::class, 'edit'])->name('units.edit');
            Route::put('/units/{unit}', [UnitController::class, 'update'])->name('units.update');
            Route::delete('/units/{unit}', [UnitController::class, 'destroy'])->name('units.destroy');
            Route::get('/areas', [AdminController::class, 'areas'])->name('areas');
            Route::post('/areas', [AdminController::class, 'storeArea'])->name('areas.store');
            Route::get('/gaps', [AdminController::class, 'gaps'])->name('gaps');
        });
    });
});
