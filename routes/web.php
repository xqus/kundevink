<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DemoController;
use App\Http\Controllers\HelpController;
use App\Http\Controllers\PublicController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SearchConsoleController;
use App\Http\Controllers\SharedController;
use App\Http\Controllers\SiteController;
use App\Http\Controllers\SiteSettingsController;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Route;
use Illuminate\View\Middleware\ShareErrorsFromSession;

// No session here, so that people who only read about the product get no cookies.
Route::withoutMiddleware([StartSession::class, ShareErrorsFromSession::class, PreventRequestForgery::class])->group(function () {
    Route::view('/', 'landing')->name('landing');
    Route::view('/personvern', 'privacy')->name('privacy');
    Route::get('/terms', fn () => config('kundevink.provider.name') ? view('terms') : abort(404))->name('terms');
    Route::get('/demo/{page?}', DemoController::class)->where('page', 'takk')->name('demo');
    Route::get('/statistikk/{publicId}', PublicController::class)->middleware('throttle:60,1')->name('public');

    Route::get('/sitemap.xml', [HelpController::class, 'sitemap'])->name('sitemap');

    Route::controller(HelpController::class)->prefix('help')->group(function () {
        Route::get('/', 'index')->name('help');
        Route::get('/search', 'search')->middleware('throttle:60,1')->name('help.search');
        Route::get('/search.json', 'searchIndex')->name('help.index');
        Route::get('/{section}', 'section')->name('help.section');
        Route::get('/{section}/{article}', 'article')->name('help.article');
    });
    // The help section lived under /hjelp on its first day.
    Route::get('/hjelp/{path?}', [HelpController::class, 'moved'])->where('path', '.*');
});

Route::middleware('guest')->controller(AuthController::class)->group(function () {
    Route::get('/logg-inn', 'showLogin')->name('login');
    Route::post('/logg-inn', 'login')->middleware('throttle:login');
    Route::get('/registrer', 'showRegister')->name('register');
    Route::post('/registrer', 'register')->middleware('throttle:10,1');
    Route::get('/glemt-passord', 'showForgot')->name('password.request');
    Route::post('/glemt-passord', 'sendReset')->middleware('throttle:5,1')->name('password.email');
    Route::get('/nytt-passord/{token}', 'showReset')->name('password.reset');
    Route::post('/nytt-passord', 'reset')->middleware('throttle:10,1')->name('password.update');
});

// Links in the Monday email and links the owner shares, which work without signing in.
Route::controller(SharedController::class)->middleware('throttle:120,1')->group(function () {
    Route::get('/delt/{token}', 'dashboard')->name('shared');
    Route::get('/delt/{token}/detaljer/{dimension}', 'details')->name('shared.details');
    Route::get('/delt/{token}/search-terms', 'searchTerms')->name('shared.search-terms');
    Route::get('/avmeld/{token}', 'confirmUnsubscribe')->name('reports.unsubscribe');
    Route::post('/avmeld/{token}', 'unsubscribe');
});

// The address from before.
Route::permanentRedirect('/n/{site}/sokeord', '/n/{site}/search-terms');
Route::permanentRedirect('/delt/{token}/sokeord', '/delt/{token}/search-terms');

Route::middleware('auth')->group(function () {
    Route::post('/logg-ut', [AuthController::class, 'logout'])->name('logout');

    Route::get('/google/callback', [SearchConsoleController::class, 'callback'])->name('search.callback');

    Route::get('/oversikt', [SiteController::class, 'index'])->name('home');

    Route::controller(AccountController::class)->prefix('konto')->group(function () {
        Route::get('/', 'edit')->name('account');
        Route::patch('/utseende', 'theme')->name('account.theme');
        Route::patch('/ukedager', 'weekdays')->name('account.weekdays');
        Route::patch('/passord', 'password')->name('account.password');
        Route::middleware('manage')->group(function () {
            Route::patch('/', 'update')->name('account.update');
            Route::delete('/logo', 'removeLogo')->name('account.logo.remove');
            Route::post('/brukere', 'invite')->middleware('throttle:20,1')->name('account.invite');
            Route::delete('/brukere/{user}', 'removeUser')->name('account.users.remove');
        });
    });

    Route::middleware('manage')->group(function () {
        Route::get('/nettsteder/nytt', [SiteController::class, 'create'])->name('sites.create');
        Route::post('/nettsteder', [SiteController::class, 'store'])->name('sites.store');
    });

    Route::prefix('n/{site}')->group(function () {
        Route::controller(DashboardController::class)->group(function () {
            Route::get('/', 'show')->name('dashboard');
            Route::get('/live', 'live')->name('live');
            Route::get('/live/kart', 'liveMap')->name('live.map');
            Route::get('/detaljer/{dimension}', 'details')->name('details');
            Route::get('/search-terms', 'searchTerms')->name('search-terms');
            Route::get('/kundevink', 'kundevink')->name('kundevink');
            Route::get('/kundevink/{day}/{event}', 'kundevinkDetail')->where('day', '\d{4}-\d{2}-\d{2}')->whereNumber('event')->name('kundevink.show');
            Route::get('/okter', 'visits')->name('visits');
            Route::get('/okter/{day}/{visit}', 'visitDetail')->where('day', '\d{4}-\d{2}-\d{2}')->whereNumber('visit')->name('visits.show');
        });
        Route::get('/mandagsmail', [ReportController::class, 'show'])->name('reports');
        Route::get('/mandagsmail/visning', [ReportController::class, 'preview'])->name('reports.preview');

        Route::middleware('manage')->group(function () {
            Route::controller(DashboardController::class)->group(function () {
                Route::post('/visninger', 'saveView')->name('views.store');
                Route::delete('/visninger/{view}', 'deleteView')->name('views.destroy');
            });
            Route::controller(ReportController::class)->prefix('mandagsmail')->group(function () {
                Route::patch('/', 'update')->name('reports.update');
                Route::post('/test', 'test')->middleware('throttle:5,1')->name('reports.test');
                Route::post('/mottakere', 'addRecipient')->name('reports.recipients.store');
                Route::delete('/mottakere/{recipient}', 'removeRecipient')->name('reports.recipients.destroy');
            });
            Route::controller(SearchConsoleController::class)->prefix('innstillinger/google')->group(function () {
                Route::post('/', 'connect')->middleware('throttle:20,1')->name('search.connect');
                Route::get('/', 'choose')->name('search.choose');
                Route::put('/', 'update')->name('search.update');
                Route::delete('/', 'disconnect')->name('search.disconnect');
            });
            Route::controller(SiteSettingsController::class)->prefix('innstillinger')->group(function () {
                Route::get('/', 'edit')->name('settings');
                Route::patch('/', 'update')->name('settings.update');
                Route::patch('/handlinger', 'action')->name('settings.action');
                Route::put('/offentlig', 'publish')->name('settings.publish');
                Route::post('/lenke', 'share')->name('settings.share');
                Route::delete('/lenke', 'unshare')->name('settings.unshare');
                Route::post('/kunder', 'inviteClient')->middleware('throttle:20,1')->name('settings.clients.store');
                Route::delete('/kunder/{user}', 'removeClient')->name('settings.clients.destroy');
                Route::delete('/', 'destroy')->name('settings.destroy');
            });
        });
    });
});
