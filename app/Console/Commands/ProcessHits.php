<?php

namespace App\Console\Commands;

use App\Tracking\HitProcessor;
use Illuminate\Console\Command;

class ProcessHits extends Command
{
    protected $signature = 'kundevink:behandle';

    protected $description = 'Gjør innkomne treff om til besøk og hendelser';

    public function handle(HitProcessor $processor): int
    {
        $this->info($processor->drain().' treff behandlet.');

        return self::SUCCESS;
    }
}
