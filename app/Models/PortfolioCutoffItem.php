<?php

namespace App\Models;

use Database\Factories\PortfolioCutoffItemFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['portfolio_cutoff_id', 'receivable_document_id', 'document_number', 'issued_at', 'due_at', 'original_amount', 'balance_at_cutoff', 'days_overdue', 'aging_bucket', 'reported_collected_amount', 'confirmed_collected_amount', 'pending_amount', 'management_status'])]
class PortfolioCutoffItem extends Model
{
    /** @use HasFactory<PortfolioCutoffItemFactory> */
    use HasFactory;

    public function cutoff(): BelongsTo
    {
        return $this->belongsTo(PortfolioCutoff::class, 'portfolio_cutoff_id');
    }

    public function receivableDocument(): BelongsTo
    {
        return $this->belongsTo(ReceivableDocument::class);
    }

    public function allocations(): HasMany
    {
        return $this->hasMany(CollectionAllocation::class);
    }

    protected function casts(): array
    {
        return [
            'issued_at' => 'datetime', 'due_at' => 'datetime',
            'original_amount' => 'decimal:2', 'balance_at_cutoff' => 'decimal:2',
            'reported_collected_amount' => 'decimal:2', 'confirmed_collected_amount' => 'decimal:2',
            'pending_amount' => 'decimal:2',
        ];
    }
}
