<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;

class SetAdmin extends Command
{
    protected $signature = 'user:admin
        {email : The email address the user signs in with}
        {--off : Take the access away}';

    protected $description = 'Let a user see and change how every account is invoiced, at /admin';

    public function handle(): int
    {
        $user = User::firstWhere('email', mb_strtolower(trim($this->argument('email'))));
        if (! $user) {
            $this->error('Nobody signs in with that email address.');

            return self::FAILURE;
        }
        // Not fillable, so that no form can ever set it.
        $user->forceFill(['is_admin' => ! $this->option('off')])->save();
        $this->info($user->is_admin ? "{$user->email} can open ".route('admin').'.' : "{$user->email} can no longer open the admin pages.");

        return self::SUCCESS;
    }
}
