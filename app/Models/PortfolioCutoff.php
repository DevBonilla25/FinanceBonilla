<?php

namespace App\Models;

use App\Enums\PortfolioCutoffStatus;
use Database\Factories\PortfolioCutoffFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['company_id', 'customer_id', 'created_by', 'assigned_to', 'number', 'cutoff_date', 'status', 'total_amount', 'overdue_amount', 'not_due_amount', 'confirmed_collected_amount', 'pending_amount', 'notes', 'assigned_at', 'closed_at'])]
class PortfolioCutoff extends Model
{
    /** @use HasFactory<PortfolioCutoffFactory> */
    use HasFactory;

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function items(): HasMany
    {
        return $this->hasMany(PortfolioCutoffItem::class);
    }

    public function actions(): HasMany
    {
        return $this->hasMany(CollectionAction::class);
    }

    public function paymentPromises(): HasMany
    {
        return $this->hasMany(PaymentPromise::class);
    }

    public function reportedCollections(): HasMany
    {
        return $this->hasMany(ReportedCollection::class);
    }

    protected function casts(): array
    {
        return [
            'cutoff_date' => 'date',
            'status' => PortfolioCutoffStatus::class,
            'total_amount' => 'decimal:2',
            'overdue_amount' => 'decimal:2',
            'not_due_amount' => 'decimal:2',
            'confirmed_collected_amount' => 'decimal:2',
            'pending_amount' => 'decimal:2',
            'assigned_at' => 'datetime',
            'closed_at' => 'datetime',
        ];
    }
}
