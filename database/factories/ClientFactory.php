<?php

namespace Database\Factories;

use App\Models\Client;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Client>
 */
class ClientFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'name' => fake()->name(),
            'email' => fake()->unique()->userName() . '@example.com',
            'company' => fake()->company(),
            'address' => fake()->streetAddress() . "\n" . fake()->city() . ', ' . fake()->stateAbbr() . ' ' . fake()->postcode(),
        ];
    }
}
