<?php

namespace Database\Factories;

use App\Enums\CollectionPaymentMethod;
use App\Enums\CollectionVerificationStatus;
use App\Models\Company;
use App\Models\Customer;
use App\Models\ReportedCollection;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ReportedCollection>
 */
class ReportedCollectionFactory extends Factory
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
            'customer_id' => Customer::factory(),
            'collector_id' => User::factory(),
            'reported_at' => now(),
            'reported_amount' => fake()->randomFloat(2, 10, 1000),
            'confirmed_amount' => 0,
            'payment_method' => CollectionPaymentMethod::Cash,
            'verification_status' => CollectionVerificationStatus::Pending,
        ];
    }
}
