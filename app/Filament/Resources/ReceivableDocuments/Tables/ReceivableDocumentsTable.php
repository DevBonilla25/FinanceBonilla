<?php

namespace App\Filament\Resources\ReceivableDocuments\Tables;

use App\Models\ReceivableDocument;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class ReceivableDocumentsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('company.name')->label('Empresa')->sortable(),
                TextColumn::make('customer.identification')->label('Cedula/RUC')->searchable(),
                TextColumn::make('customer.name')->label('Cliente')->searchable()->sortable(),
                TextColumn::make('document_number')->label('Factura')->searchable(),
                TextColumn::make('issued_at')->label('Emision')->date('d/m/Y')->sortable(),
                TextColumn::make('due_at')->label('Vencimiento')->date('d/m/Y')->sortable(),
                TextColumn::make('days_overdue')
                    ->label('Dias vencidos')
                    ->state(fn (ReceivableDocument $record): int => $record->due_at?->isPast() ? (int) $record->due_at->startOfDay()->diffInDays(now()->startOfDay()) : 0)
                    ->badge()
                    ->color(fn (int $state): string => match (true) {
                        $state > 90 => 'danger', $state > 30 => 'warning', default => 'gray'
                    }),
                TextColumn::make('original_amount')->label('Valor original')->money('USD')->sortable(),
                TextColumn::make('current_balance')->label('Saldo')->money('USD')->sortable(),
                TextColumn::make('synced_at')->label('Sincronizado')->dateTime('d/m/Y H:i')->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Filter::make('overdue')
                    ->label('Solo vencidas')
                    ->query(fn (Builder $query): Builder => $query->whereDate('due_at', '<', today())),
            ])
            ->defaultSort('due_at');
    }
}
