<?php

namespace Database\Factories;

use App\Models\Account;
use Illuminate\Database\Eloquent\Factories\Factory;

class SiteFactory extends Factory
{
    public function definition(): array
    {
        return [
            'account_id' => fn () => Account::create(['type' => 'standalone', 'name' => 'Eksempel Rørlegger AS'])->id,
            'name' => 'Eksempel Rørlegger AS',
            'domain' => 'eksempel-rorlegger.example',
        ];
    }
}
