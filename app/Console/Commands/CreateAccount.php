<?php

namespace App\Console\Commands;

use App\Models\Account;
use App\Models\User;
use App\Support\Invitations;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

use function Laravel\Prompts\select;
use function Laravel\Prompts\text;

class CreateAccount extends Command
{
    protected $signature = 'account:create
        {--type= : standalone or agency}
        {--company= : Name of the business or agency}
        {--name= : Name of the user}
        {--email= : The email address the user signs in with}';

    protected $description = 'Create an agency or standalone account, and show a link for choosing a password';

    public function handle(): int
    {
        // Every answer can be given as an option, for places that cannot ask, such as the command field in Forge.
        $asks = $this->input->isInteractive() && $this->hasTerminal();
        $data = [
            'type' => $this->option('type') ?? ($asks ? select('What kind of account?', ['standalone' => 'Standalone business', 'agency' => 'Web agency']) : 'standalone'),
            'company' => $this->option('company') ?? ($asks ? text('Name of the business or agency', required: true) : null),
            'name' => $this->option('name') ?? ($asks ? text('Name of the user', required: true) : null),
            'email' => $this->option('email') ?? ($asks ? text('Email address', required: true) : null),
        ];
        // The website is in Norwegian, the commands are in English.
        App::setLocale('en');
        $validator = Validator::make($data, [
            'type' => ['required', 'in:standalone,agency'],
            'company' => ['required', 'string', 'max:100'],
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:255', 'unique:users'],
        ], ['required' => 'Missing :attribute.'], ['type' => '--type', 'company' => '--company', 'name' => '--name', 'email' => '--email']);
        if ($validator->fails()) {
            $this->error(implode(PHP_EOL, $validator->errors()->all()));

            return self::FAILURE;
        }

        $user = DB::transaction(fn (): User => User::create([
            'account_id' => Account::create(['type' => $data['type'], 'name' => $data['company']])->id,
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => Str::random(60),
        ]));
        $token = Password::broker('invitations')->createToken($user);
        $this->info('The account is ready. Choose a password here. The link works for seven days, and only once:');
        $this->line(Invitations::link($user, $token));

        return self::SUCCESS;
    }

    /** Forge does not pass --no-interaction, so the input alone looks as if someone could answer. */
    protected function hasTerminal(): bool
    {
        return stream_isatty(STDIN);
    }
}
