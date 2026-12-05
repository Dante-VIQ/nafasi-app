<?php

use App\Http\Controllers\Staff\AccountController;
use App\Http\Controllers\Staff\AdminController;
use App\Http\Controllers\Staff\StatusController;
use Illuminate\Support\Facades\Route;

// Staff only. Everything here has a session and CSRF protection.
Route::prefix('staff')->group(function () {
    Route::middleware('guest')->group(function () {
        Route::get('/login', [AccountController::class, 'showLogin'])->name('login');
        Route::post('/login', [AccountController::class, 'login'])->middleware('throttle:20,1');
    });

<<<<<<< HEAD
    // auth.session signs out other devices when a password changes.
    Route::middleware(['auth', 'auth.session'])->group(function () {
        Route::get('/', [StatusController::class, 'home'])->name('staff.home');
        Route::post('/status', [StatusController::class, 'report'])->middleware('throttle:30,1')->name('staff.status');
        Route::get('/password', [AccountController::class, 'showPassword'])->name('staff.password');
        Route::put('/password', [AccountController::class, 'updatePassword'])->middleware('throttle:6,1');
        Route::post('/logout', [AccountController::class, 'logout'])->name('staff.logout');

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
=======
Route::get('/search', \App\Livewire\GlobalSearch::class)->name('search');

Route::middleware(['auth', '2fa'])->group(function () {
    Route::get('/dashboard', function () {
        $user = auth()->user();

        if ($user->isPlatformOwner() || $user->hasRole('super-admin')) {
            return redirect('/platform/dashboard');
        }
        if ($user->isVerificationPartner()) {
            return redirect('/verification/queue');
        }
        if ($user->isTenantAdmin()) {
            return redirect('/tenant/dashboard');
        }
        if ($user->isFacilityStaff()) {
            return redirect('/facility/dashboard');
        }
        if ($user->isCoordinator()) {
            return redirect('/coordinator/dashboard');
        }

        return redirect('/');
    })->name('dashboard');
});
// ============================================
// PUBLIC — No Authentication
// ============================================
Route::post('/ussd', [UssdController::class, 'handle'])->name('ussd.handle');
Route::post('/sms/webhook', [SmsWebhookController::class, 'handle'])->name('sms.webhook');

Route::get('/', LandingPage::class)
    ->middleware([InitializePublicTenant::class])
    ->name('home');

Route::get('/about', AboutPage::class)->name('about');
Route::get('/privacy', PrivacyPolicy::class)->name('privacy');
Route::get('/terms', TermsOfService::class)->name('terms');
Route::get('/find-help', LandingPage::class)->name('find-help');
Route::get('/offline', fn () => view('offline'))->name('offline');

// Crisis & Reporting (public, anonymous)
Route::get('/crisis-chat', CrisisChat::class)->name('crisis.chat');
Route::get('/report/anonymous', AnonymousReportForm::class)->name('report.anonymous');
Route::get('/emergency', EmergencyDispatchForm::class)->name('emergency.dispatch');

// ============================================
// CENTRAL ROUTES (Platform Owner, Super Admin, Verification Partner)
// These routes do NOT use tenant switching.
// ============================================
// foreach (config('tenancy.central_domains') as $domain) {
//     Route::domain($domain)->middleware(['auth'])->group(function () {
Route::middleware(['auth'])->group(function () {

    // Profile (available to all authenticated users)
    Route::get('/profile', ProfilePage::class)->name('profile');
    Route::get('/profile/security', ProfilePage::class)->name('profile.security');




>>>>>>> 3a2566b (nafasi phase 1 fix)
});
