<?php

namespace App\Models;

use Database\Factories\CollectionAllocationFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['reported_collection_id', 'portfolio_cutoff_item_id', 'reported_amount', 'confirmed_amount'])]
class CollectionAllocation extends Model
{
    /** @use HasFactory<CollectionAllocationFactory> */
    use HasFactory;

    public function reportedCollection(): BelongsTo
    {
        return $this->belongsTo(ReportedCollection::class);
    }

    public function cutoffItem(): BelongsTo
    {
        return $this->belongsTo(PortfolioCutoffItem::class, 'portfolio_cutoff_item_id');
    }

    protected function casts(): array
    {
        return ['reported_amount' => 'decimal:2', 'confirmed_amount' => 'decimal:2'];
    }
}
