<?php

namespace App\Models;

use App\Enums\CollectionPaymentMethod;
use App\Enums\CollectionVerificationStatus;
use Database\Factories\ReportedCollectionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable(['company_id', 'customer_id', 'portfolio_cutoff_id', 'collector_id', 'collection_action_id', 'replacement_of_id', 'reported_at', 'reported_amount', 'confirmed_amount', 'payment_method', 'bank_name', 'account_number', 'reference', 'check_number', 'check_due_date', 'deposited_at', 'cleared_at', 'deposit_reference', 'deposit_evidence_path', 'evidence_path', 'verification_status', 'notes', 'verified_by', 'verified_at'])]
class ReportedCollection extends Model
{
    /** @use HasFactory<ReportedCollectionFactory> */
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

    public function collectionAction(): BelongsTo
    {
        return $this->belongsTo(CollectionAction::class);
    }

    public function allocations(): HasMany
    {
        return $this->hasMany(CollectionAllocation::class);
    }

    public function events(): HasMany
    {
        return $this->hasMany(ReportedCollectionEvent::class);
    }

    public function replacementOf(): BelongsTo
    {
        return $this->belongsTo(self::class, 'replacement_of_id');
    }

    public function replacement(): HasOne
    {
        return $this->hasOne(self::class, 'replacement_of_id');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->whereNotIn('verification_status', [
            CollectionVerificationStatus::Cancelled,
            CollectionVerificationStatus::Replaced,
        ]);
    }

    public function matches(): HasMany
    {
        return $this->hasMany(MorfeusPaymentMatch::class);
    }

    protected function casts(): array
    {
        return [
            'reported_at' => 'datetime', 'reported_amount' => 'decimal:2',
            'confirmed_amount' => 'decimal:2', 'verification_status' => CollectionVerificationStatus::class,
            'payment_method' => CollectionPaymentMethod::class,
            'check_due_date' => 'date', 'deposited_at' => 'datetime', 'cleared_at' => 'datetime',
            'verified_at' => 'datetime',
        ];
    }
}
