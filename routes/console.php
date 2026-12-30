<?php

use Illuminate\Support\Facades\Schedule;

// Everything runs from "php artisan schedule:run" every minute. No queue worker is needed.
Schedule::command('kundevink:behandle')->everyTenSeconds()->withoutOverlapping(5);
Schedule::command('kundevink:vedlikehold')->hourlyAt(7)->withoutOverlapping(60)->runInBackground();
Schedule::command('kundevink:stedsdata')->monthlyOn(3, '04:20')->runInBackground();

// Repeated through the morning in case the server was down at seven. Nobody gets it twice.
Schedule::command('kundevink:mandagsmail')
    ->timezone(config('kundevink.timezone'))
    ->mondays()->everyFifteenMinutes()->between('7:00', '12:00')
    ->withoutOverlapping(60)->runInBackground();
