<?php

use App\Http\Controllers\Staff\AccountController;
use App\Http\Controllers\Staff\AdminController;
use App\Http\Controllers\Staff\FacilityController;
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

        Route::middleware('facility')->prefix('facility')->name('facility.')->group(function () {
            Route::get('/', [FacilityController::class, 'edit'])->name('edit');
            Route::put('/', [FacilityController::class, 'update'])->name('update');
            Route::post('/users', [FacilityController::class, 'addUser'])->middleware('throttle:10,1')->name('users.store');
            Route::post('/users/{user}/password', [FacilityController::class, 'resetUser'])->name('users.reset');
            Route::delete('/users/{user}', [FacilityController::class, 'removeUser'])->name('users.destroy');
        });

        Route::middleware('admin')->name('admin.')->group(function () {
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
            Route::get('/areas', [AdminController::class, 'areas'])->name('areas');
            Route::post('/areas', [AdminController::class, 'storeArea'])->name('areas.store');
            Route::get('/gaps', [AdminController::class, 'gaps'])->name('gaps');
        });
    });
});
