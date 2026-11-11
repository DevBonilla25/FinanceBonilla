<?php

namespace App\Models;

use Database\Factories\CustomerFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['company_id', 'morfeus_id', 'identification', 'name', 'business_name', 'address', 'phone', 'email', 'credit_limit', 'credit_days', 'morfeus_seller_id', 'credit_blocked', 'is_vip', 'source_status', 'source_updated_at', 'synced_at'])]
class Customer extends Model
{
    /** @use HasFactory<CustomerFactory> */
    use HasFactory;

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function receivableDocuments(): HasMany
    {
        return $this->hasMany(ReceivableDocument::class);
    }

    public function portfolioCutoffs(): HasMany
    {
        return $this->hasMany(PortfolioCutoff::class);
    }

    protected function casts(): array
    {
        return [
            'credit_limit' => 'decimal:2',
            'credit_blocked' => 'boolean',
            'is_vip' => 'boolean',
            'source_updated_at' => 'datetime',
            'synced_at' => 'datetime',
        ];
    }
}
