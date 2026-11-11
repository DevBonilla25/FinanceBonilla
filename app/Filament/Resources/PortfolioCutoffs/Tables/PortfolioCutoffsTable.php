<?php

namespace App\Filament\Resources\PortfolioCutoffs\Tables;

use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class PortfolioCutoffsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('number')->label('Corte')->searchable()->sortable(),
                TextColumn::make('company.name')->label('Empresa')->sortable(),
                TextColumn::make('customer.name')->label('Cliente')->searchable()->sortable(),
                TextColumn::make('cutoff_date')->label('Fecha de corte')->date('d/m/Y')->sortable(),
                TextColumn::make('assignee.name')->label('Gestor')->placeholder('Sin asignar'),
                TextColumn::make('status')->label('Estado')->badge(),
                TextColumn::make('total_amount')->label('Total al corte')->money('USD')->sortable(),
                TextColumn::make('overdue_amount')->label('Vencido')->money('USD')->sortable(),
                TextColumn::make('confirmed_collected_amount')->label('Cobrado confirmado')->money('USD')->sortable(),
                TextColumn::make('pending_amount')->label('Pendiente')->money('USD')->sortable(),
                TextColumn::make('created_at')->label('Generado')->dateTime('d/m/Y H:i')->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('status')->label('Estado')->options([
                    'draft' => 'Borrador', 'assigned' => 'Asignado', 'in_progress' => 'En gestion',
                    'managed' => 'Gestionado', 'partially_reconciled' => 'Conciliado parcialmente',
                    'reconciled' => 'Conciliado', 'closed' => 'Cerrado', 'cancelled' => 'Cancelado',
                ]),
            ])
            ->recordActions([ViewAction::make()])
            ->defaultSort('created_at', 'desc');
    }
}
