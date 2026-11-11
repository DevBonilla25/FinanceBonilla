<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum CollectionPaymentMethod: string implements HasColor, HasLabel
{
    case Transfer = 'transfer';
    case Deposit = 'deposit';
    case Check = 'check';
    case Cash = 'cash';
    case Other = 'other';

    public function getLabel(): string
    {
        return match ($this) {
            self::Transfer => 'Transferencia',
            self::Deposit => 'Depósito directo',
            self::Check => 'Cheque',
            self::Cash => 'Efectivo',
            self::Other => 'Otro',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Transfer, self::Deposit => 'info',
            self::Check => 'warning',
            self::Cash => 'success',
            self::Other => 'gray',
        };
    }
}
