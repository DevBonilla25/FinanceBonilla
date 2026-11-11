<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum DocumentType: string implements HasColor, HasLabel
{
    case Invoice = 'invoice';
    case DebitNote = 'debit_note';

    public function getLabel(): string
    {
        return match ($this) {
            self::Invoice => 'Factura',
            self::DebitNote => 'Nota de débito',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Invoice => 'info',
            self::DebitNote => 'warning',
        };
    }
}
