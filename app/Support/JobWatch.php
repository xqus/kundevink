<?php

namespace App\Support;

use Illuminate\Support\Facades\Cache;

/** Remembers when each scheduled job last went well. */
class JobWatch
{
    /** Minutes that can pass before a job is late. Long enough for a missed run or two, and for Google being away for a while. */
    private const LIMITS = [
        'hits:process' => 15,
        'reports:send' => 45,
        'stats:maintain' => 150,
        'search:fetch' => 360,
    ];

    public static function succeeded(string $job): void
    {
        Cache::forever(self::key($job), now()->timestamp);
    }

    /** @return list<string> */
    public static function late(): array
    {
        return array_values(array_filter(array_keys(self::LIMITS), function (string $job): bool {
            // On a new server, or when the cache has been emptied, the time starts now.
            Cache::add(self::key($job), now()->timestamp);

            return Cache::get(self::key($job)) < now()->subMinutes(self::LIMITS[$job])->timestamp;
        }));
    }

    private static function key(string $job): string
    {
        return 'job-succeeded:'.$job;
    }
}
