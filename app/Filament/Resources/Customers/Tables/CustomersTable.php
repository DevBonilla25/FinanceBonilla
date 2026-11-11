<?php

namespace App\Filament\Resources\Customers\Tables;

use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

class CustomersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('company.name')->label('Empresa')->sortable(),
                TextColumn::make('identification')->label('Cedula/RUC')->searchable(),
                TextColumn::make('name')->label('Cliente')->searchable()->sortable(),
                TextColumn::make('phone')->label('Telefono')->searchable(),
                TextColumn::make('credit_days')->label('Dias credito')->numeric()->sortable(),
                TextColumn::make('receivable_documents_sum_current_balance')->label('Saldo')->money('USD')->sortable(),
                IconColumn::make('credit_blocked')->label('Bloqueado')->boolean(),
                TextColumn::make('synced_at')->label('Sincronizado')->dateTime('d/m/Y H:i')->sortable(),
            ])
            ->filters([
                TernaryFilter::make('credit_blocked')->label('Credito bloqueado'),
            ])
            ->defaultSort('name');
    }
}
