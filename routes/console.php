<?php

use Illuminate\Support\Facades\Schedule;

// Everything runs from "php artisan schedule:run" every minute. No queue worker is needed.
Schedule::command('hits:process')->everyTenSeconds()->withoutOverlapping(5);
Schedule::command('stats:maintain')->hourlyAt(7)->withoutOverlapping(60)->runInBackground();
Schedule::command('geo:download')->monthlyOn(3, '04:20')->runInBackground();
// A new server has no location data, and every visitor would be in an unknown place until the next month.
Schedule::command('geo:download')->everyFiveMinutes()->when(fn (): bool => ! is_file(config('kundevink.geo_database')))
    ->withoutOverlapping(30)->runInBackground();

// Each site is refreshed every six hours. In between the command picks up new connections and older days.
Schedule::command('search:fetch')->everyFifteenMinutes()->withoutOverlapping(60)->runInBackground();

// The command picks the sites where it is Monday morning. Repeated in case the server was down. Nobody gets it twice.
Schedule::command('reports:send')
    ->everyFifteenMinutes()
    ->withoutOverlapping(60)->runInBackground();
