<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum CollectionVerificationStatus: string implements HasColor, HasLabel
{
    case Pending = 'pending';
    case CheckReceived = 'check_received';
    case CheckDeposited = 'check_deposited';
    case CheckClearing = 'check_clearing';
    case Confirmed = 'confirmed';
    case PartiallyConfirmed = 'partially_confirmed';
    case NotFound = 'not_found';
    case Rejected = 'rejected';
    case Replaced = 'replaced';
    case Cancelled = 'cancelled';

    public function getLabel(): string
    {
        return match ($this) {
            self::Pending => 'Pendiente de validación',
            self::CheckReceived => 'Cheque recibido',
            self::CheckDeposited => 'Cheque depositado',
            self::CheckClearing => 'Cheque en compensación',
            self::Confirmed => 'Confirmado',
            self::PartiallyConfirmed => 'Confirmado parcialmente',
            self::NotFound => 'No encontrado',
            self::Rejected => 'Rechazado',
            self::Replaced => 'Reemplazado',
            self::Cancelled => 'Cancelado',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Confirmed => 'success',
            self::PartiallyConfirmed, self::CheckDeposited => 'info',
            self::Pending, self::CheckReceived, self::CheckClearing => 'warning',
            self::Rejected, self::NotFound, self::Cancelled => 'danger',
            self::Replaced => 'gray',
        };
    }
}
