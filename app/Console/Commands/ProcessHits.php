<?php

namespace App\Console\Commands;

use App\Tracking\HitProcessor;
use Illuminate\Console\Command;

class ProcessHits extends Command
{
    protected $signature = 'hits:process';

    /** The name from before, in case a server still calls it. */
    protected $aliases = ['kundevink:behandle'];

    protected $description = 'Turn waiting hits into visits and events';

    public function handle(HitProcessor $processor): int
    {
        $this->info($processor->drain().' hits processed.');

        return self::SUCCESS;
    }
}
