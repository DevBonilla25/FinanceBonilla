<?php

namespace App\Filament\Resources\CollectionActions\Schemas;

use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class CollectionActionForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Hidden::make('collector_id')->default(fn (): ?int => auth()->id()),
                Select::make('company_id')->label('Empresa')->relationship('company', 'name')->required()->live(),
                Select::make('customer_id')
                    ->label('Cliente')
                    ->relationship('customer', 'name', fn ($query, $get) => $query->where('company_id', $get('company_id')))
                    ->searchable(['name', 'identification'])->preload()->required(),
                Select::make('portfolio_cutoff_id')
                    ->label('Corte relacionado')
                    ->relationship('cutoff', 'number', fn ($query, $get) => $query->where('company_id', $get('company_id')))
                    ->searchable()->preload(),
                Select::make('channel')->label('Canal')->options([
                    'call' => 'Llamada', 'whatsapp' => 'WhatsApp', 'email' => 'Correo',
                    'visit' => 'Visita', 'office' => 'Oficina', 'other' => 'Otro',
                ])->required(),
                Select::make('result')->label('Resultado')->options([
                    'no_answer' => 'Sin respuesta', 'contacted' => 'Contactado',
                    'payment_promised' => 'Promesa de pago', 'payment_reported' => 'Pago reportado',
                    'partial_payment' => 'Pago parcial', 'dispute' => 'Reclamo',
                    'documentation_requested' => 'Solicita documentos', 'debt_disputed' => 'Desconoce deuda',
                    'invalid_contact' => 'Contacto invalido', 'rescheduled' => 'Reprogramado',
                    'unreachable' => 'No localizable', 'refused' => 'Negativa de pago',
                ])->required(),
                DateTimePicker::make('managed_at')->label('Fecha de gestion')->default(now())->required(),
                DateTimePicker::make('next_action_at')->label('Proximo seguimiento'),
                TextInput::make('reported_amount')->label('Valor reportado')->numeric()->type('text')->prefix('$'),
                Textarea::make('notes')->label('Detalle de la gestion')->required()->columnSpanFull(),
            ]);
    }
}
