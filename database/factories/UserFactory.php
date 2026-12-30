<?php

namespace Database\Factories;

use App\Models\Account;
use Illuminate\Database\Eloquent\Factories\Factory;

class UserFactory extends Factory
{
    public function definition(): array
    {
        return [
            'account_id' => fn () => Account::create(['type' => 'standalone', 'name' => 'Eksempel Rørlegger AS'])->id,
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'password' => 'passord-til-test',
        ];
    }

    public function agency(string $name = 'Eksempel Webbyrå'): static
    {
        return $this->state(fn () => ['account_id' => Account::create(['type' => 'agency', 'name' => $name])->id]);
    }

    public function client(): static
    {
        return $this->state(['account_id' => null]);
    }
}
