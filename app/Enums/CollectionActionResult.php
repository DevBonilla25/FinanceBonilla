<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum CollectionActionResult: string implements HasColor, HasLabel
{
    case NoAnswer = 'no_answer';
    case Contacted = 'contacted';
    case PaymentPromised = 'payment_promised';
    case PaymentReported = 'payment_reported';
    case PartialPayment = 'partial_payment';
    case Dispute = 'dispute';
    case DocumentationRequested = 'documentation_requested';
    case DebtDisputed = 'debt_disputed';
    case InvalidContact = 'invalid_contact';
    case Rescheduled = 'rescheduled';
    case Unreachable = 'unreachable';
    case Refused = 'refused';

    public function getLabel(): string
    {
        return match ($this) {
            self::NoAnswer => 'Sin respuesta',
            self::Contacted => 'Contactado',
            self::PaymentPromised => 'Promesa de pago',
            self::PaymentReported => 'Pago reportado',
            self::PartialPayment => 'Pago parcial',
            self::Dispute => 'Reclamo',
            self::DocumentationRequested => 'Solicita documentos',
            self::DebtDisputed => 'Desconoce la deuda',
            self::InvalidContact => 'Contacto inválido',
            self::Rescheduled => 'Reprogramado',
            self::Unreachable => 'No localizable',
            self::Refused => 'Negativa de pago',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::PaymentReported, self::PartialPayment => 'success',
            self::Contacted, self::DocumentationRequested => 'info',
            self::PaymentPromised, self::Rescheduled => 'warning',
            self::Dispute, self::DebtDisputed, self::InvalidContact, self::Unreachable, self::Refused => 'danger',
            self::NoAnswer => 'gray',
        };
    }
}
