<?php

namespace Database\Factories;

use App\Models\Account;
use Illuminate\Database\Eloquent\Factories\Factory;

class UserFactory extends Factory
{
    public function definition(): array
    {
        return [
            'account_id' => fn () => Account::create(['name' => 'Eksempel Rørlegger AS'])->id,
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'password' => 'password-for-testing',
        ];
    }

    public function whiteLabel(string $name = 'Eksempel Webbyrå'): static
    {
        return $this->state(fn () => ['account_id' => Account::create(['name' => $name, 'white_label' => true])->id]);
    }

    public function client(): static
    {
        return $this->state(['account_id' => null]);
    }
}
