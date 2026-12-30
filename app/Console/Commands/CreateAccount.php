<?php

namespace App\Console\Commands;

use App\Models\Account;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

use function Laravel\Prompts\password;
use function Laravel\Prompts\select;
use function Laravel\Prompts\text;

class CreateAccount extends Command
{
    protected $signature = 'kundevink:konto';

    protected $description = 'Oppretter en byråkonto eller frittstående konto med én bruker';

    public function handle(): int
    {
        $data = [
            'type' => select('Hva slags konto?', ['standalone' => 'Frittstående bedrift', 'agency' => 'Webbyrå']),
            'company' => text('Navn på bedriften eller byrået', required: true),
            'name' => text('Navnet på brukeren', required: true),
            'email' => text('E-postadresse', required: true),
            'password' => password('Passord, minst 10 tegn', required: true),
        ];
        $validator = Validator::make($data, ['email' => 'email|unique:users', 'password' => 'min:10']);
        if ($validator->fails()) {
            $this->error($validator->errors()->first());

            return self::FAILURE;
        }

        DB::transaction(fn () => User::create([
            'account_id' => Account::create(['type' => $data['type'], 'name' => $data['company']])->id,
            ...array_intersect_key($data, array_flip(['name', 'email', 'password'])),
        ]));
        $this->info('Kontoen er klar. Logg inn på '.route('login'));

        return self::SUCCESS;
    }
}
