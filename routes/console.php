<?php

use App\Support\JobPulse;
use Illuminate\Support\Facades\Schedule;

// Everything runs from "php artisan schedule:run" every minute. No queue worker is needed.
// JobPulse tells updown.io when a job went well. The first one only says that the scheduler itself is running.
Schedule::call(fn () => JobPulse::send('scheduler'))->name('scheduler-pulse')->everyFiveMinutes();
Schedule::command('hits:process')->everyTenSeconds()->withoutOverlapping(5)
    ->onSuccess(fn () => JobPulse::send('hits:process'));
Schedule::command('stats:maintain')->hourlyAt(7)->withoutOverlapping(60)->runInBackground()
    ->onSuccess(fn () => JobPulse::send('stats:maintain'));
// The file is new once a month. Twice, because updown.io can wait 30 days at most, and a month can be longer.
Schedule::command('geo:download')->twiceMonthly(3, 17, '04:20')->runInBackground()
    ->onSuccess(fn () => JobPulse::send('geo:download'));
// A new server has no location data, and every visitor would be in an unknown place until the next month.
Schedule::command('geo:download')->everyFiveMinutes()->when(fn (): bool => ! is_file(config('product.geo_database')))
    ->withoutOverlapping(30)->runInBackground();

// Each site is refreshed every six hours. In between the command picks up new connections and older days.
Schedule::command('search:fetch')->everyFifteenMinutes()->withoutOverlapping(60)->runInBackground()
    ->onSuccess(fn () => JobPulse::send('search:fetch'));

// The command picks the sites where it is Monday morning. Repeated in case the server was down. Nobody gets it twice.
Schedule::command('reports:send')
    ->everyFifteenMinutes()
    ->withoutOverlapping(60)->runInBackground()
    ->onSuccess(fn () => JobPulse::send('reports:send'));

// Our own list of invoices to make, on the morning of the 1st. Repeated in case the server was down. Each month is sent once.
Schedule::command('invoices:send')->hourlyAt(3)->withoutOverlapping(30)->runInBackground()
    ->onSuccess(fn () => JobPulse::send('invoices:send'));
