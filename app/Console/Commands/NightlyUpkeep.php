<?php

namespace App\Console\Commands;

use App\Models\Site;
use App\Models\SiteInvitation;
use App\Stats\Partitions;
use App\Stats\Rollup;
use App\Tracking\VisitorHash;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Throwable;

/** Safe to run at any time and as often as you like. */
class NightlyUpkeep extends Command
{
    protected $signature = 'stats:maintain';

    /** The name from before, in case a server still calls it. */
    protected $aliases = ['kundevink:vedlikehold'];

    protected $description = 'Save daily totals, delete old raw data and yesterday\'s salt';

    public function handle(Rollup $rollup, Partitions $partitions): int
    {
        SiteInvitation::where('sent_at', '<', now()->subDays(SiteInvitation::KEPT_DAYS))->delete();

        $failed = false;
        foreach (Site::query()->lazyById() as $site) {
            try {
                $rollup->catchUp($site);
            } catch (Throwable $e) {
                report($e);
                $failed = true;
            }
        }

        VisitorHash::forgetBefore(Site::earliestToday());
        // Laravel never removes what has expired here. The limit on hits has the visitor hash in its key.
        DB::table(config('cache.stores.database.table'))->where('expiration', '<', now()->getTimestamp())->delete();
        $partitions->extend();

        // Raw visits are only deleted once every daily total is safely stored.
        if ($failed) {
            $this->error('Some daily totals failed, so no raw data was deleted.');

            return self::FAILURE;
        }
        $partitions->prune();

        return self::SUCCESS;
    }
}
