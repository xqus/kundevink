<?php

namespace App\Support;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/** Tells updown.io that a scheduled job went well. Each job has its own check there, and silence raises the alarm. */
class JobPulse
{
    public static function send(string $job): void
    {
        $url = config('services.updown')[$job] ?? null;
        if (blank($url)) {
            return;
        }

        // A job must never fail because of this.
        try {
            // Every call costs money, and some jobs run every few seconds. Just under five minutes, so a job that runs every five is always told.
            if (Cache::add('pulse-sent:'.$job, true, 290)) {
                Http::connectTimeout(3)->timeout(5)->retry(2, 1000)->get($url)->throw();
            }
        } catch (Throwable $e) {
            // The message holds the address, which is secret.
            Log::warning("updown.io was not told about {$job} (".class_basename($e).')');
        }
    }
}
