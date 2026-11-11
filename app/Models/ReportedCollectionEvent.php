<?php

namespace App\Models;

use App\Enums\CollectionVerificationStatus;
use App\Enums\ReportedCollectionEventType;
use Database\Factories\ReportedCollectionEventFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['reported_collection_id', 'user_id', 'type', 'previous_status', 'new_status', 'confirmed_amount', 'notes'])]
class ReportedCollectionEvent extends Model
{
    /** @use HasFactory<ReportedCollectionEventFactory> */
    use HasFactory;

    public function reportedCollection(): BelongsTo
    {
        return $this->belongsTo(ReportedCollection::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    protected function casts(): array
    {
        return [
            'type' => ReportedCollectionEventType::class,
            'previous_status' => CollectionVerificationStatus::class,
            'new_status' => CollectionVerificationStatus::class,
            'confirmed_amount' => 'decimal:2',
        ];
    }
}
