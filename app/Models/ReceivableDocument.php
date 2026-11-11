<?php

namespace App\Models;

use App\Enums\DocumentType;
use Database\Factories\ReceivableDocumentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['company_id', 'customer_id', 'source_type', 'morfeus_id', 'document_number', 'issued_at', 'due_at', 'original_amount', 'current_balance', 'morfeus_point_of_sale_id', 'morfeus_seller_id', 'source_status', 'synced_at'])]
class ReceivableDocument extends Model
{
    /** @use HasFactory<ReceivableDocumentFactory> */
    use HasFactory;

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    protected function casts(): array
    {
        return [
            'source_type' => DocumentType::class,
            'issued_at' => 'datetime',
            'due_at' => 'datetime',
            'original_amount' => 'decimal:2',
            'current_balance' => 'decimal:2',
            'synced_at' => 'datetime',
        ];
    }
}
