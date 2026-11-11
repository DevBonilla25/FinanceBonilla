<?php

namespace App\Filament\Resources\PortfolioCutoffs\Schemas;

use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Schemas\Schema;

class PortfolioCutoffForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('company_id')
                    ->label('Empresa')
                    ->relationship('company', 'name')
                    ->required()
                    ->live(),
                Select::make('customer_id')
                    ->label('Cliente')
                    ->relationship('customer', 'name', fn ($query, $get) => $query->where('company_id', $get('company_id')))
                    ->searchable(['name', 'identification'])
                    ->preload()
                    ->required(),
                DatePicker::make('cutoff_date')->label('Fecha de corte')->default(today())->maxDate(today())->required(),
                Select::make('assigned_to')
                    ->label('Gestor asignado')
                    ->relationship('assignee', 'name', fn ($query) => $query->role('gestor'))
                    ->searchable()
                    ->preload(),
                Textarea::make('notes')->label('Observaciones')->columnSpanFull(),
            ]);
    }
}
