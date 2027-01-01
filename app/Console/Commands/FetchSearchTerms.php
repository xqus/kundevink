<?php

namespace App\Console\Commands;

use App\Models\SearchConnection;
use App\Search\Importer;
use App\Search\LostAccess;
use App\Search\SearchConsole;
use Illuminate\Console\Command;
use Throwable;

class FetchSearchTerms extends Command
{
    protected $signature = 'search:fetch';

    protected $description = 'Fetch search terms from Google Search Console for the sites that are connected';

    public function handle(Importer $importer): int
    {
        if (! SearchConsole::isConfigured()) {
            $this->info('GOOGLE_CLIENT_ID and GOOGLE_CLIENT_SECRET are not set, so there is nothing to fetch.');

            return self::SUCCESS;
        }

        $failed = 0;
        $connections = SearchConnection::whereNotNull('property')->whereNull('lost_access_at')->lazyById(50);
        foreach ($connections as $connection) {
            try {
                $importer->catchUp($connection);
            } catch (LostAccess) {
                // The owner sees this on the dashboard and can connect again.
                $connection->update(['lost_access_at' => now()]);
            } catch (Throwable $e) {
                report($e);
                $failed++;
            }
        }
        $this->info($failed ? "{$failed} sites failed. They are tried again next time." : 'Done.');

        return $failed ? self::FAILURE : self::SUCCESS;
    }
}
