<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum PaymentPromiseStatus: string implements HasColor, HasLabel
{
    case Pending = 'pending';
    case Fulfilled = 'fulfilled';
    case PartiallyFulfilled = 'partially_fulfilled';
    case Overdue = 'overdue';
    case Cancelled = 'cancelled';
    case Rescheduled = 'rescheduled';

    public function getLabel(): string
    {
        return match ($this) {
            self::Pending => 'Pendiente',
            self::Fulfilled => 'Cumplida',
            self::PartiallyFulfilled => 'Cumplida parcialmente',
            self::Overdue => 'Vencida',
            self::Cancelled => 'Cancelada',
            self::Rescheduled => 'Reprogramada',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Fulfilled => 'success',
            self::PartiallyFulfilled => 'info',
            self::Pending, self::Rescheduled => 'warning',
            self::Overdue, self::Cancelled => 'danger',
        };
    }
}
