<?php

namespace App\Console\Commands;

use App\Models\Account;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

use function Laravel\Prompts\select;
use function Laravel\Prompts\text;

class CreateAccount extends Command
{
    protected $signature = 'kundevink:konto
        {--type= : standalone eller agency}
        {--bedrift= : Navn på bedriften eller byrået}
        {--navn= : Navnet på brukeren}
        {--epost= : E-postadressen brukeren logger inn med}';

    protected $description = 'Oppretter en byråkonto eller frittstående konto, og viser en lenke for å velge passord';

    public function handle(): int
    {
        // Every answer can be given as an option, for places that cannot ask, such as the command field in Forge.
        $asks = $this->input->isInteractive() && $this->hasTerminal();
        $data = [
            'type' => $this->option('type') ?? ($asks ? select('Hva slags konto?', ['standalone' => 'Frittstående bedrift', 'agency' => 'Webbyrå']) : 'standalone'),
            'company' => $this->option('bedrift') ?? ($asks ? text('Navn på bedriften eller byrået', required: true) : null),
            'name' => $this->option('navn') ?? ($asks ? text('Navnet på brukeren', required: true) : null),
            'email' => $this->option('epost') ?? ($asks ? text('E-postadresse', required: true) : null),
        ];
        $validator = Validator::make($data, [
            'type' => ['required', 'in:standalone,agency'],
            'company' => ['required', 'string', 'max:100'],
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:255', 'unique:users'],
        ], ['required' => 'Mangler :attribute.'], ['type' => '--type', 'company' => '--bedrift', 'name' => '--navn', 'email' => '--epost']);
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
        $this->info('Kontoen er klar. Velg passord her, lenken virker i sju dager og bare én gang:');
        $this->line(route('password.reset', ['token' => $token, 'email' => $user->email, 'invitasjon' => 1]));

        return self::SUCCESS;
    }

    /** Forge does not pass --no-interaction, so the input alone looks as if someone could answer. */
    protected function hasTerminal(): bool
    {
        return stream_isatty(STDIN);
    }
}
