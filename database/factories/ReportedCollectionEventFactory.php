<?php

namespace Database\Factories;

use App\Enums\CollectionVerificationStatus;
use App\Enums\ReportedCollectionEventType;
use App\Models\ReportedCollection;
use App\Models\ReportedCollectionEvent;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ReportedCollectionEvent>
 */
class ReportedCollectionEventFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'reported_collection_id' => ReportedCollection::factory(),
            'user_id' => User::factory(),
            'type' => ReportedCollectionEventType::Supported,
            'new_status' => CollectionVerificationStatus::Pending,
        ];
    }
}
