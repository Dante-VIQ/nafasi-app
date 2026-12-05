<?php

use App\Http\Middleware\EnsureAdmin;
use App\Http\Middleware\SecurityHeaders;
use App\Http\Middleware\SetLocale;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Support\Facades\Route;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        // Public pages deliberately sit outside the "web" group: no session, no cookies.
        then: fn () => Route::middleware([SetLocale::class])->group(__DIR__.'/../routes/public.php'),
    )
    ->withMiddleware(function (Middleware $middleware): void {
<<<<<<< HEAD
        $middleware->trustHosts();
        $middleware->append(SecurityHeaders::class);
        $middleware->alias(['admin' => EnsureAdmin::class]);
        $middleware->redirectGuestsTo(fn () => route('login'));
        $middleware->redirectUsersTo(fn () => route('staff.home'));
=======
        $middleware->alias([
            '2fa' => RequireTwoFactorAuth::class,
            // 'user.tenant' => InitializeUserTenant::class,
            // 'switch.tenant' => SwitchTenantDatabase::class,
            'tenant.session' => InitializeTenancyFromSession::class,
            'role' => CheckRole::class,
            'permission' => CheckPermission::class,
            'public.tenant' => InitializePublicTenant::class,
             'api.token' => \App\Http\Middleware\VerifyApiToken::class,
             'switch.tenant' => \App\Http\Middleware\SwitchTenant::class,
                 'api.key' => \App\Http\Middleware\VerifyApiKey::class,

        ]);

        $middleware->web(append: [
            // SecurityHeaders::class,     // Security headers on every response
            // SanitizeInput::class,       // Strip XSS/SQL injection from all input
            EncryptCookies::class,
            VerifyCsrfToken::class,
            \App\Http\Middleware\SwitchTenant::class,
        ]);
        $middleware->validateCsrfTokens(except: [
            'ussd',
            'ussd/*',
            'sms/webhook',
            'api/*',
        ]);

>>>>>>> 3a2566b (nafasi phase 1 fix)
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->dontFlash(['latitude', 'longitude', 'current_password', 'password', 'password_confirmation']);
    })->create();
