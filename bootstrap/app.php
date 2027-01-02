<?php

use App\Http\Controllers\TrackController;
use App\Http\Middleware\EnglishAddresses;
use App\Http\Middleware\IsAdmin;
use App\Http\Middleware\ManagesSite;
use App\Http\Middleware\RemembersView;
use App\Http\Middleware\SecurityHeaders;
use App\Http\Middleware\ShowsOpenAccounts;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Support\Facades\Route;
use Sentry\Laravel\Integration;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        // Outside the web group, so that a hit never starts a session or sets a cookie.
        then: fn () => Route::post('/h', TrackController::class)->name('track'),
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->web(append: [SecurityHeaders::class, EnglishAddresses::class]);
        $middleware->alias(['manage' => ManagesSite::class, 'remember' => RemembersView::class, 'admin' => IsAdmin::class, 'open' => ShowsOpenAccounts::class]);
        $middleware->redirectGuestsTo(fn () => route('login'));
        $middleware->redirectUsersTo(fn () => route('home'));
        // Mail clients unsubscribe with a plain POST.
        $middleware->preventRequestForgery(except: ['unsubscribe/*', 'avmeld/*']);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // What is sent is decided in config/sentry.php. Nothing is without an address to send to.
        Integration::handles($exceptions);
    })->create();
