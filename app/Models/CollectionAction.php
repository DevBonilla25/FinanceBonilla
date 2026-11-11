<?php

namespace App\Models;

use App\Enums\CollectionActionChannel;
use App\Enums\CollectionActionResult;
use Database\Factories\CollectionActionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable(['company_id', 'customer_id', 'portfolio_cutoff_id', 'portfolio_cutoff_item_id', 'collector_id', 'channel', 'result', 'notes', 'managed_at', 'next_action_at', 'followed_up_at', 'followed_up_by_action_id', 'reported_amount', 'evidence_path'])]
class CollectionAction extends Model
{
    /** @use HasFactory<CollectionActionFactory> */
    use HasFactory;

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function cutoff(): BelongsTo
    {
        return $this->belongsTo(PortfolioCutoff::class, 'portfolio_cutoff_id');
    }

    public function collector(): BelongsTo
    {
        return $this->belongsTo(User::class, 'collector_id');
    }

    public function cutoffItem(): BelongsTo
    {
        return $this->belongsTo(PortfolioCutoffItem::class, 'portfolio_cutoff_item_id');
    }

    public function paymentPromise(): HasOne
    {
        return $this->hasOne(PaymentPromise::class);
    }

    public function followedUpByAction(): BelongsTo
    {
        return $this->belongsTo(self::class, 'followed_up_by_action_id');
    }

    protected function casts(): array
    {
        return [
            'channel' => CollectionActionChannel::class,
            'result' => CollectionActionResult::class,
            'managed_at' => 'datetime',
            'next_action_at' => 'datetime',
            'followed_up_at' => 'datetime',
            'reported_amount' => 'decimal:2',
        ];
    }
}
