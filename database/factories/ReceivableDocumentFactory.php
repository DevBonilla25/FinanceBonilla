<?php

namespace Database\Factories;

use App\Enums\DocumentType;
use App\Models\Company;
use App\Models\Customer;
use App\Models\ReceivableDocument;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ReceivableDocument>
 */
class ReceivableDocumentFactory extends Factory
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
            'source_type' => DocumentType::Invoice,
            'morfeus_id' => fake()->unique()->numberBetween(1, 999999),
            'document_number' => fake()->unique()->numerify('001-001-#########'),
            'issued_at' => now()->subDays(45),
            'due_at' => now()->subDays(15),
            'original_amount' => 100,
            'current_balance' => 100,
            'source_status' => 'A',
            'synced_at' => now(),
        ];
    }
}
