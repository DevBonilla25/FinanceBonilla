<?php

namespace App\Models;

use Database\Factories\MorfeusPaymentMatchFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['reported_collection_id', 'morfeus_receipt_id', 'morfeus_receipt_number', 'morfeus_paid_at', 'matched_amount', 'match_method', 'confidence', 'matched_by', 'notes'])]
class MorfeusPaymentMatch extends Model
{
    /** @use HasFactory<MorfeusPaymentMatchFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return ['morfeus_paid_at' => 'datetime', 'matched_amount' => 'decimal:2', 'confidence' => 'decimal:2'];
    }
}
