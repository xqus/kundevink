<?php

namespace App\Console\Commands;

use App\Support\JobWatch;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

class CheckJobs extends Command
{
    protected $signature = 'jobs:check';

    protected $description = 'Tell updown.io that the scheduled jobs are running. Silence makes it raise the alarm';

    public function handle(): int
    {
        if ($late = JobWatch::late()) {
            $message = 'Scheduled jobs are late: '.implode(', ', $late);
            Log::warning($message);
            $this->error($message);

            return self::FAILURE;
        }

        $url = config('services.updown.pulse_url');
        if (blank($url)) {
            $this->info('All jobs are running. UPDOWN_PULSE_URL is not set, so nobody was told.');

            return self::SUCCESS;
        }

        try {
            Http::connectTimeout(5)->timeout(10)->retry(2, 1000)->get($url)->throw();
        } catch (Throwable $e) {
            // The message holds the address, which is secret.
            $message = 'updown.io could not be reached ('.class_basename($e).')';
            Log::warning($message);
            $this->error($message);

            return self::FAILURE;
        }
        $this->info('All jobs are running, and updown.io has been told.');

        return self::SUCCESS;
    }
}
