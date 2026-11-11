<?php

namespace Database\Factories;

use App\Models\Company;
use App\Models\Customer;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Customer>
 */
class CustomerFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'company_id' => Company::factory(),
            'morfeus_id' => fake()->unique()->numberBetween(1, 999999),
            'identification' => fake()->numerify('#############'),
            'name' => fake()->name(),
            'business_name' => fake()->company(),
            'address' => fake()->address(),
            'phone' => fake()->phoneNumber(),
            'email' => fake()->safeEmail(),
            'credit_limit' => fake()->randomFloat(2, 0, 10000),
            'credit_days' => fake()->randomElement([0, 15, 30, 45, 60]),
            'credit_blocked' => false,
            'is_vip' => false,
            'source_status' => 'A',
            'synced_at' => now(),
        ];
    }
}
