<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum ReportedCollectionEventType: string implements HasColor, HasLabel
{
    case Supported = 'supported';
    case StatusChanged = 'status_changed';
    case Confirmed = 'confirmed';
    case Rejected = 'rejected';
    case Replaced = 'replaced';

    public function getLabel(): string
    {
        return match ($this) {
            self::Supported => 'Cobro respaldado',
            self::StatusChanged => 'Estado actualizado',
            self::Confirmed => 'Cobro confirmado',
            self::Rejected => 'Cobro rechazado',
            self::Replaced => 'Cobro reemplazado',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Confirmed => 'success',
            self::Supported, self::StatusChanged => 'info',
            self::Rejected => 'danger',
            self::Replaced => 'gray',
        };
    }
}
