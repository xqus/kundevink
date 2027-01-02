<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\AdminController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CompanyController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DemoController;
use App\Http\Controllers\FunnelController;
use App\Http\Controllers\GoalController;
use App\Http\Controllers\HelpController;
use App\Http\Controllers\MovedController;
use App\Http\Controllers\PublicController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SearchConsoleController;
use App\Http\Controllers\SharedController;
use App\Http\Controllers\SiteController;
use App\Http\Controllers\SiteInvitationController;
use App\Http\Controllers\SiteSettingsController;
use App\Http\Controllers\WaitingListController;
use App\Http\Middleware\EnglishAddresses;
use App\Http\Middleware\HelpForClients;
use App\Http\Middleware\KnowsWhoIsSignedIn;
use App\Support\Address;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Route;
use Illuminate\View\Middleware\ShareErrorsFromSession;

// No session here, so that people who only read about the product get no cookies.
// KnowsWhoIsSignedIn reads the one that people who are signed in already have.
Route::withoutMiddleware([StartSession::class, ShareErrorsFromSession::class, PreventRequestForgery::class])->group(function () {
    Route::view('/', 'landing')->middleware(KnowsWhoIsSignedIn::class)->name('landing');
    Route::post('/waiting-list', [WaitingListController::class, 'store'])->middleware(['throttle:10,1', KnowsWhoIsSignedIn::class])->name('waiting-list');
    Route::get('/waiting-list', fn () => redirect('/#waiting-list'));
    Route::view('/waiting-list/thanks', 'waiting-list-thanks')->name('waiting-list.thanks');
    // Shown in the frame of the help section. Agreements and Google point to these addresses, so they stay outside /help.
    Route::middleware([KnowsWhoIsSignedIn::class, HelpForClients::class])->group(function () {
        Route::get('/privacy', [HelpController::class, 'document'])->defaults('document', 'privacy')->name('privacy');
        Route::get('/terms', [HelpController::class, 'document'])->defaults('document', 'terms')->name('terms');
        Route::get('/data-processing-agreement', [HelpController::class, 'document'])->defaults('document', 'data-processing-agreement')->name('dpa');
    });
    Route::get('/demo/{page?}', DemoController::class)->where('page', 'thanks')->name('demo');
    Route::get('/stats/{publicId}', PublicController::class)->middleware(['throttle:60,1', KnowsWhoIsSignedIn::class])->name('public');

    Route::get('/sitemap.xml', [HelpController::class, 'sitemap'])->name('sitemap');

    Route::controller(HelpController::class)->middleware([KnowsWhoIsSignedIn::class, HelpForClients::class])->prefix('help')->group(function () {
        Route::get('/', 'index')->name('help');
        Route::get('/search', 'search')->middleware('throttle:60,1')->name('help.search');
        Route::get('/search.json', 'searchIndex')->withoutMiddleware(KnowsWhoIsSignedIn::class)->name('help.index');
        Route::get('/{section}', 'section')->name('help.section');
        Route::get('/{section}/{article}', 'article')->name('help.article');
    });
    // The help section lived under /hjelp on its first day.
    Route::get('/hjelp/{path?}', [HelpController::class, 'moved'])->where('path', '.*');

    // Every other address was Norwegian on the first days too. Links to them are out in emails and shared links.
    Route::get('/{old}/{path?}', MovedController::class)->withoutMiddleware(EnglishAddresses::class)->where(['old' => implode('|', array_keys(Address::ROOTS)), 'path' => '.*']);
    Route::permanentRedirect('/demo/takk', '/demo/thanks');
    Route::permanentRedirect('/bilder/dashbord.png', '/images/dashboard.png');
});

Route::middleware('guest')->controller(AuthController::class)->group(function () {
    Route::get('/login', 'showLogin')->name('login');
    Route::post('/login', 'login')->middleware('throttle:login');
    Route::get('/register', 'showRegister')->name('register');
    Route::post('/register', 'register')->middleware('throttle:10,1');
    Route::get('/forgot-password', 'showForgot')->name('password.request');
    Route::post('/forgot-password', 'sendReset')->middleware('throttle:5,1')->name('password.email');
    Route::get('/reset-password/{token}', 'showReset')->name('password.reset');
    Route::post('/reset-password', 'reset')->middleware('throttle:10,1')->name('password.update');
});

// The link in an invitation to see a site. Works both with and without a user.
Route::controller(SiteInvitationController::class)->middleware('throttle:30,1')->group(function () {
    Route::get('/invitation/{token}', 'show')->name('invitation');
    Route::post('/invitation/{token}', 'accept')->name('invitation.accept');
    Route::delete('/invitation/{token}', 'decline')->name('invitation.decline');
});

// Links in the Monday email and links the owner shares, which work without signing in.
Route::controller(SharedController::class)->middleware('throttle:120,1')->group(function () {
    Route::get('/shared/{token}', 'dashboard')->name('shared');
    Route::get('/shared/{token}/details/{dimension}', 'details')->name('shared.details');
    Route::get('/shared/{token}/search-terms', 'searchTerms')->name('shared.search-terms');
    Route::get('/shared/{token}/filter-values', 'filterValues')->name('shared.filter-values');
    Route::get('/unsubscribe/{token}', 'confirmUnsubscribe')->name('reports.unsubscribe');
    Route::post('/unsubscribe/{token}', 'unsubscribe');
    // Mail clients post straight to the address in emails we sent before it was in English.
    Route::post('/avmeld/{token}', 'unsubscribe');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    // Answers from the list of sites, for those who have shown that the address is theirs.
    Route::post('/invitations/{invitation}/accept', [SiteInvitationController::class, 'acceptFromList'])->whereNumber('invitation')->name('invitations.accept');
    Route::post('/invitations/{invitation}/decline', [SiteInvitationController::class, 'declineFromList'])->whereNumber('invitation')->name('invitations.decline');

    Route::get('/google/callback', [SearchConsoleController::class, 'callback'])->name('search.callback');

    Route::get('/sites', [SiteController::class, 'index'])->name('home');

    Route::controller(AccountController::class)->prefix('account')->group(function () {
        Route::get('/', 'edit')->name('account');
        Route::delete('/shared/{site}', 'leave')->name('account.leave');
        Route::patch('/name', 'name')->name('account.name');
        Route::patch('/theme', 'theme')->name('account.theme');
        Route::patch('/weekdays', 'weekdays')->name('account.weekdays');
        Route::patch('/view', 'view')->name('account.view');
        Route::patch('/password', 'password')->name('account.password');
    });

    Route::middleware('manage')->controller(CompanyController::class)->prefix('company')->group(function () {
        Route::get('/', 'edit')->name('company');
        Route::patch('/', 'update')->name('company.update');
        Route::patch('/invoice-details', 'invoiceDetails')->name('company.invoice-details');
        Route::delete('/logo', 'removeLogo')->name('company.logo.remove');
        Route::post('/users', 'invite')->middleware('throttle:20,1')->name('company.invite');
        Route::delete('/users/{user}', 'removeUser')->name('company.users.remove');
    });

    Route::middleware('manage')->group(function () {
        Route::get('/sites/new', [SiteController::class, 'create'])->name('sites.create');
        Route::post('/sites', [SiteController::class, 'store'])->name('sites.store');
    });

    Route::middleware('admin')->controller(AdminController::class)->prefix('admin')->group(function () {
        Route::get('/', 'index')->name('admin');
        Route::get('/invoices', 'invoices')->name('admin.invoices');
        Route::get('/accounts/{account}', 'show')->whereNumber('account')->name('admin.account');
        Route::patch('/accounts/{account}', 'update')->whereNumber('account')->name('admin.account.update');
        Route::patch('/accounts/{account}/payment', 'payment')->whereNumber('account')->name('admin.account.payment');
    });

    Route::middleware('open')->prefix('sites/{site}')->group(function () {
        Route::controller(DashboardController::class)->group(function () {
            Route::middleware('remember')->group(function () {
                Route::get('/', 'show')->name('dashboard');
                Route::get('/details/{dimension}', 'details')->name('details');
                Route::get('/search-terms', 'searchTerms')->name('search-terms');
                Route::get('/leads', 'leads')->name('leads');
                Route::get('/leads/{day}/{event}', 'leadDetail')->where('day', '\d{4}-\d{2}-\d{2}')->whereNumber('event')->name('leads.show');
                Route::get('/sessions', 'visits')->name('visits');
            });
            Route::get('/filter-values', 'filterValues')->name('filter-values');
            Route::get('/live', 'live')->name('live');
            Route::get('/live/map', 'liveMap')->name('live.map');
            Route::get('/sessions/{day}/{visit}', 'visitDetail')->where('day', '\d{4}-\d{2}-\d{2}')->whereNumber('visit')->name('visits.show');
        });
        Route::get('/goals', [GoalController::class, 'index'])->middleware('remember')->name('goals');
        Route::get('/funnels', [FunnelController::class, 'index'])->middleware('remember')->name('funnels');
        Route::get('/funnels/{funnel}', [FunnelController::class, 'show'])->whereNumber('funnel')->middleware('remember')->name('funnels.show');
        Route::get('/weekly-report', [ReportController::class, 'show'])->name('reports');
        Route::get('/weekly-report/preview', [ReportController::class, 'preview'])->name('reports.preview');

        Route::middleware('manage')->group(function () {
            Route::controller(DashboardController::class)->group(function () {
                Route::post('/views', 'saveView')->name('views.store');
                Route::patch('/views/{view}', 'renameView')->name('views.update');
                Route::delete('/views/{view}', 'deleteView')->name('views.destroy');
            });
            Route::controller(GoalController::class)->prefix('goals')->group(function () {
                Route::get('/new', 'create')->name('goals.create');
                Route::post('/', 'store')->name('goals.store');
                Route::get('/{goal}/edit', 'edit')->name('goals.edit');
                Route::patch('/{goal}', 'update')->name('goals.update');
                Route::delete('/{goal}', 'destroy')->name('goals.destroy');
            });
            Route::controller(FunnelController::class)->prefix('funnels')->group(function () {
                Route::get('/new', 'create')->name('funnels.create');
                Route::post('/', 'store')->name('funnels.store');
                Route::get('/{funnel}/edit', 'edit')->name('funnels.edit');
                Route::patch('/{funnel}', 'update')->name('funnels.update');
                Route::delete('/{funnel}', 'destroy')->name('funnels.destroy');
            });
            Route::controller(ReportController::class)->prefix('weekly-report')->group(function () {
                Route::patch('/', 'update')->name('reports.update');
                Route::post('/test', 'test')->middleware('throttle:5,1')->name('reports.test');
                Route::post('/recipients', 'addRecipient')->name('reports.recipients.store');
                Route::delete('/recipients/{recipient}', 'removeRecipient')->name('reports.recipients.destroy');
            });
            Route::controller(SearchConsoleController::class)->prefix('settings/google')->group(function () {
                Route::post('/', 'connect')->middleware('throttle:20,1')->name('search.connect');
                Route::get('/', 'show')->name('settings.google');
                Route::get('/choose', 'choose')->name('search.choose');
                Route::put('/', 'update')->name('search.update');
                Route::delete('/', 'disconnect')->name('search.disconnect');
            });
            Route::controller(SiteSettingsController::class)->prefix('settings')->group(function () {
                Route::get('/', 'edit')->name('settings');
                Route::get('/tracking-code', 'trackingCode')->name('settings.tracking-code');
                Route::get('/leads', 'leads')->name('settings.leads');
                Route::get('/sharing', 'sharing')->name('settings.sharing');
                Route::get('/public', 'publicPage')->name('settings.public');
                Route::patch('/', 'update')->name('settings.update');
                Route::patch('/actions', 'action')->name('settings.action');
                Route::put('/public', 'publish')->name('settings.publish');
                Route::post('/link', 'share')->name('settings.share');
                Route::delete('/link', 'unshare')->name('settings.unshare');
                Route::post('/clients', 'inviteClient')->middleware('throttle:20,1')->name('settings.clients.store');
                Route::post('/invitations/{invitation}', 'resendInvitation')->whereNumber('invitation')->middleware('throttle:20,1')->name('settings.invitations.resend');
                Route::delete('/invitations/{invitation}', 'withdrawInvitation')->whereNumber('invitation')->name('settings.invitations.destroy');
                Route::delete('/clients/{user}', 'removeClient')->name('settings.clients.destroy');
                Route::delete('/', 'destroy')->name('settings.destroy');
            });
        });
    });
});
