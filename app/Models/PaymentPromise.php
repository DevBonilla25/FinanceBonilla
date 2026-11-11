<?php

namespace App\Models;

use App\Enums\PaymentPromiseStatus;
use Database\Factories\PaymentPromiseFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable(['company_id', 'customer_id', 'portfolio_cutoff_id', 'collection_action_id', 'rescheduled_from_id', 'collector_id', 'promised_for', 'promised_amount', 'confirmed_amount', 'expected_payment_method', 'status', 'fulfilled_at', 'notes'])]
class PaymentPromise extends Model
{
    /** @use HasFactory<PaymentPromiseFactory> */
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

    public function collectionAction(): BelongsTo
    {
        return $this->belongsTo(CollectionAction::class);
    }

    public function rescheduledFrom(): BelongsTo
    {
        return $this->belongsTo(self::class, 'rescheduled_from_id');
    }

    public function rescheduledTo(): HasOne
    {
        return $this->hasOne(self::class, 'rescheduled_from_id');
    }

    public function events(): HasMany
    {
        return $this->hasMany(PaymentPromiseEvent::class);
    }

    public function collector(): BelongsTo
    {
        return $this->belongsTo(User::class, 'collector_id');
    }

    protected function casts(): array
    {
        return [
            'promised_for' => 'date', 'promised_amount' => 'decimal:2',
            'confirmed_amount' => 'decimal:2', 'status' => PaymentPromiseStatus::class,
            'fulfilled_at' => 'datetime',
        ];
    }
}
