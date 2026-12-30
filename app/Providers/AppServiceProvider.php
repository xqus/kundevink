<?php

namespace App\Providers;

use App\Models\Site;
use App\Tracking\Geo;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(Geo::class);
    }

    public function boot(): void
    {
        Model::shouldBeStrict(! $this->app->isProduction());
        Password::defaults(fn () => Password::min(10));
        Paginator::defaultSimpleView('partials.pagination');
        URL::forceHttps($this->app->isProduction());

        // A site in the address is only found when the signed-in user may see it.
        Route::bind('site', fn (string $id): Site => Auth::user()?->visibleSites()->where('public_id', $id)->first() ?? abort(404));
    }
}
