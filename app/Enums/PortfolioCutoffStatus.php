<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum PortfolioCutoffStatus: string implements HasColor, HasLabel
{
    case Draft = 'draft';
    case Assigned = 'assigned';
    case InProgress = 'in_progress';
    case Managed = 'managed';
    case PartiallyReconciled = 'partially_reconciled';
    case Reconciled = 'reconciled';
    case Closed = 'closed';
    case Cancelled = 'cancelled';

    public function getLabel(): string
    {
        return match ($this) {
            self::Draft => 'Borrador',
            self::Assigned => 'Asignado',
            self::InProgress => 'En gestión',
            self::Managed => 'Gestionado',
            self::PartiallyReconciled => 'Conciliado parcialmente',
            self::Reconciled => 'Conciliado',
            self::Closed => 'Cerrado',
            self::Cancelled => 'Cancelado',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Reconciled, self::Closed => 'success',
            self::Assigned, self::PartiallyReconciled => 'info',
            self::InProgress, self::Managed => 'warning',
            self::Cancelled => 'danger',
            self::Draft => 'gray',
        };
    }
}
