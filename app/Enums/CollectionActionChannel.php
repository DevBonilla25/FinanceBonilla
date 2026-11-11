<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum CollectionActionChannel: string implements HasColor, HasLabel
{
    case Call = 'call';
    case WhatsApp = 'whatsapp';
    case Email = 'email';
    case Visit = 'visit';
    case Office = 'office';
    case Other = 'other';

    public function getLabel(): string
    {
        return match ($this) {
            self::Call => 'Llamada',
            self::WhatsApp => 'WhatsApp',
            self::Email => 'Correo',
            self::Visit => 'Visita',
            self::Office => 'Oficina',
            self::Other => 'Otro',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Call, self::WhatsApp => 'success',
            self::Email => 'info',
            self::Visit, self::Office => 'primary',
            self::Other => 'gray',
        };
    }
}
