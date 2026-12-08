<?php

use App\Http\Middleware\EnsureAdmin;
use App\Http\Middleware\EnsureDispatcher;
use App\Http\Middleware\EnsureFacilityAdmin;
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
        $middleware->trustHosts();
        $middleware->append(SecurityHeaders::class);
        $middleware->alias(['admin' => EnsureAdmin::class, 'facility' => EnsureFacilityAdmin::class, 'dispatch' => EnsureDispatcher::class, 'officer' => \App\Http\Middleware\EnsureOfficer::class]);
        $middleware->redirectGuestsTo(fn () => route('login'));
        $middleware->redirectUsersTo(fn () => route('staff.home'));
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->dontFlash(['latitude', 'longitude', 'current_password', 'password', 'password_confirmation']);
    })->create();
