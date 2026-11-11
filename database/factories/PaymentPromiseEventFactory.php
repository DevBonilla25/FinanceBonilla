<?php

namespace Database\Factories;

use App\Enums\PaymentPromiseEventType;
use App\Enums\PaymentPromiseStatus;
use App\Models\PaymentPromise;
use App\Models\PaymentPromiseEvent;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PaymentPromiseEvent>
 */
class PaymentPromiseEventFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'payment_promise_id' => PaymentPromise::factory(),
            'user_id' => User::factory(),
            'type' => PaymentPromiseEventType::Created,
            'new_status' => PaymentPromiseStatus::Pending->value,
            'promised_for' => fake()->dateTimeBetween('now', '+30 days'),
            'promised_amount' => fake()->randomFloat(2, 1, 1000),
        ];
    }
}
