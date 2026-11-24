<?php

namespace App\Filament\Resources\PaymentPromises\Schemas;

use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class PaymentPromiseForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Hidden::make('collector_id')->default(fn (): ?int => auth()->id()),
                Select::make('company_id')->label('Empresa')->relationship('company', 'name')->required()->live(),
                Select::make('customer_id')->label('Cliente')
                    ->relationship('customer', 'name', fn ($query, $get) => $query->where('company_id', $get('company_id')))
                    ->searchable(['name', 'identification'])->preload()->required(),
                Select::make('portfolio_cutoff_id')->label('Corte')
                    ->relationship('cutoff', 'number', fn ($query, $get) => $query->where('company_id', $get('company_id')))
                    ->searchable()->preload(),
                DatePicker::make('promised_for')->label('Fecha prometida')->minDate(today())->required(),
                TextInput::make('promised_amount')->label('Valor prometido')->numeric()->type('text')->prefix('$')->minValue(0.01)->required(),
                TextInput::make('expected_payment_method')->label('Forma de pago esperada')->maxLength(50),
                Select::make('status')->label('Estado')->options([
                    'pending' => 'Pendiente', 'fulfilled' => 'Cumplida',
                    'partially_fulfilled' => 'Cumplida parcialmente', 'overdue' => 'Vencida',
                    'cancelled' => 'Cancelada', 'rescheduled' => 'Reprogramada',
                ])->default('pending')->required(),
                Textarea::make('notes')->label('Observaciones')->columnSpanFull(),
            ]);
    }
}
