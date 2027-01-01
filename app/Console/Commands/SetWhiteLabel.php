<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;

class SetWhiteLabel extends Command
{
    protected $signature = 'account:white-label
        {email : The email address of anyone on the account}
        {--off : Turn it off. The logo and reply address are kept, in case it is turned on again}';

    protected $description = "Turn white label on or off for an account: its own name, logo and reply address instead of the product's";

    public function handle(): int
    {
        $account = User::firstWhere('email', mb_strtolower(trim($this->argument('email'))))?->account;
        if (! $account) {
            $this->error('Nobody with an account of their own signs in with that email address.');

            return self::FAILURE;
        }

        $account->update(['white_label' => ! $this->option('off')]);
        $state = $account->white_label ? 'on' : 'off';
        $this->info("White label is {$state} for {$account->name}. Sites on the account: {$account->sites()->count()}.");

        return self::SUCCESS;
    }
}
