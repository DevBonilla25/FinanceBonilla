<?php

namespace App\Models;

use App\Enums\PaymentPromiseEventType;
use App\Enums\PaymentPromiseStatus;
use Database\Factories\PaymentPromiseEventFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['payment_promise_id', 'user_id', 'type', 'previous_status', 'new_status', 'promised_for', 'promised_amount', 'notes'])]
class PaymentPromiseEvent extends Model
{
    /** @use HasFactory<PaymentPromiseEventFactory> */
    use HasFactory;

    public function paymentPromise(): BelongsTo
    {
        return $this->belongsTo(PaymentPromise::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    protected function casts(): array
    {
        return [
            'type' => PaymentPromiseEventType::class,
            'previous_status' => PaymentPromiseStatus::class,
            'new_status' => PaymentPromiseStatus::class,
            'promised_for' => 'date',
            'promised_amount' => 'decimal:2',
        ];
    }
}
