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

use function Laravel\Prompts\confirm;
use function Laravel\Prompts\text;

class CreateAccount extends Command
{
    protected $signature = 'account:create
        {--company= : Name of the business or agency}
        {--name= : Name of the user}
        {--email= : The email address the user signs in with}
        {--white-label : Show their own name, logo and reply address instead of the product\'s}
        {--type= : From before there was only one kind of account. "agency" means the same as --white-label}';

    protected $description = 'Create an account, and show a link for choosing a password';

    public function handle(): int
    {
        // Every answer can be given as an option, for places that cannot ask, such as the command field in Forge.
        $asks = $this->input->isInteractive() && $this->hasTerminal();
        $data = [
            'type' => $this->option('type'),
            'company' => $this->option('company') ?? ($asks ? text('Name of the business or agency', required: true) : null),
            'name' => $this->option('name') ?? ($asks ? text('Name of the user', required: true) : null),
            'email' => $this->option('email') ?? ($asks ? text('Email address', required: true) : null),
        ];
        // The website is in Norwegian, the commands are in English.
        App::setLocale('en');
        $validator = Validator::make($data, [
            'type' => ['nullable', 'in:standalone,agency'],
            'company' => ['required', 'string', 'max:100'],
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:255', 'unique:users'],
        ], ['required' => 'Missing :attribute.'], ['type' => '--type', 'company' => '--company', 'name' => '--name', 'email' => '--email']);
        if ($validator->fails()) {
            $this->error(implode(PHP_EOL, $validator->errors()->all()));

            return self::FAILURE;
        }

        $whiteLabel = $this->option('white-label') || $data['type'] === 'agency'
            || ($asks && $data['type'] === null && confirm('White label, with their own name and logo?', default: false));

        $user = DB::transaction(fn (): User => User::create([
            'account_id' => Account::create(['name' => $data['company'], 'white_label' => $whiteLabel])->id,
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
