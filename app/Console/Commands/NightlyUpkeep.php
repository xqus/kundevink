<?php

namespace App\Console\Commands;

use App\Models\Site;
use App\Stats\Partitions;
use App\Stats\Rollup;
use App\Tracking\VisitorHash;
use Illuminate\Console\Command;
use Throwable;

/** Safe to run at any time and as often as you like. */
class NightlyUpkeep extends Command
{
    protected $signature = 'kundevink:vedlikehold';

    protected $description = 'Lagrer dagssummer, sletter gamle rådata og gårsdagens salt';

    public function handle(Rollup $rollup, Partitions $partitions): int
    {
        $failed = false;
        foreach (Site::query()->lazyById() as $site) {
            try {
                $rollup->catchUp($site);
            } catch (Throwable $e) {
                report($e);
                $failed = true;
            }
        }

        VisitorHash::forgetBefore(local_now()->toDateString());
        $partitions->extend();

        // Raw visits are only deleted once every daily total is safely stored.
        if ($failed) {
            $this->error('Noen dagssummer feilet, så ingen rådata ble slettet.');

            return self::FAILURE;
        }
        $partitions->prune();

        return self::SUCCESS;
    }
}
