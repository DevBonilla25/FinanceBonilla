<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum PaymentPromiseEventType implements HasColor, HasLabel
{
    case Created;
    case Rescheduled;
    case RescheduledFrom;
    case Cancelled;

    public function getLabel(): string
    {
        return match ($this) {
            self::Created => 'Creada',
            self::Rescheduled => 'Reprogramada',
            self::RescheduledFrom => 'Nueva reprogramación',
            self::Cancelled => 'Cancelada',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Created => 'info',
            self::Rescheduled, self::RescheduledFrom => 'warning',
            self::Cancelled => 'danger',
        };
    }
}
