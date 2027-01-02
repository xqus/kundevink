<?php

namespace App\Providers;

use App\Help\Library;
use App\Models\Site;
use App\Support\MailProvider;
use App\Tracking\Geo;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Mail\Events\MessageSending;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View as ViewInstance;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(Geo::class);
        $this->app->singleton(Library::class, fn (): Library => new Library(resource_path('help/nb')));
    }

    public function boot(): void
    {
        Model::shouldBeStrict(! $this->app->isProduction());
        Password::defaults(fn () => Password::min(10));
        Paginator::defaultSimpleView('partials.pagination');
        URL::forceHttps($this->app->isProduction());

        // Links must go straight to us, and nobody is told who opened an email. The name is an option in
        // Mailgun's API and not a valid header, so it is only added there. It counts whatever is chosen for the domain.
        Event::listen(function (MessageSending $event): void {
            if (MailProvider::isMailgun()) {
                $event->message->getHeaders()->addTextHeader('o:tracking', 'no');
            }
        });

        // The address alone is not enough: a whole office can share one, and an attacker can use many.
        RateLimiter::for('login', fn (Request $request): array => [
            Limit::perMinute(20)->by($request->ip()),
            Limit::perMinute(5)->by(mb_strtolower($request->string('email')).'|'.$request->ip()),
        ]);

        // The menu for changing site, on every page for people who are signed in.
        View::composer('components.app', function (ViewInstance $view): void {
            $data = $view->getData();
            $site = $data['site'] ?? null;
            $user = ($data['shared'] ?? false) ? null : Auth::user();
            $others = $site && $user ? $user->visibleSites()->whereKeyNot($site->id)->limit(200)->get() : collect();
            $view->with('otherSites', $others);
            $view->with('invitationCount', $user ? $user->siteInvitations()->count() + (int) $user->hasInvitationInEmail() : 0);
            $view->with('severalSites', $site ? $others->isNotEmpty() : (bool) $user?->visibleSites()->skip(1)->take(1)->exists());
        });

        // A site in the address is only found when the signed-in user may see it.
        Route::bind('site', fn (string $id): Site => Auth::user()?->visibleSites()->where('public_id', $id)->first() ?? abort(404));
    }
}
