<?php

use Illuminate\Support\Facades\Schedule;

// Everything runs from "php artisan schedule:run" every minute. No queue worker is needed.
Schedule::command('hits:process')->everyTenSeconds()->withoutOverlapping(5);
Schedule::command('stats:maintain')->hourlyAt(7)->withoutOverlapping(60)->runInBackground();
Schedule::command('geo:download')->monthlyOn(3, '04:20')->runInBackground();

// The command picks the sites where it is Monday morning. Repeated in case the server was down. Nobody gets it twice.
Schedule::command('reports:send')
    ->everyFifteenMinutes()
    ->withoutOverlapping(60)->runInBackground();
