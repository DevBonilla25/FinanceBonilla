<?php

namespace App\Filament\Resources\PortfolioCutoffs\RelationManagers;

use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class ItemsRelationManager extends RelationManager
{
    protected static string $relationship = 'items';

    public static function canViewForRecord(Model $ownerRecord, string $pageClass): bool
    {
        $user = auth()->user();

        return $user?->can('manage_companies')
            || $user?->companies()->whereKey($ownerRecord->company_id)->exists();
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('document_number')
            ->columns([
                TextColumn::make('document_number')
                    ->label('Documento')
                    ->searchable(),
                TextColumn::make('issued_at')->label('Emisión')->date('d/m/Y'),
                TextColumn::make('due_at')->label('Vencimiento')->date('d/m/Y'),
                TextColumn::make('days_overdue')->label('Días vencidos')->badge(),
                TextColumn::make('balance_at_cutoff')->label('Saldo al corte')->money('USD'),
                TextColumn::make('confirmed_collected_amount')->label('Cobrado')->money('USD'),
                TextColumn::make('pending_amount')->label('Pendiente')->money('USD'),
            ])
            ->filters([
                //
            ])
            ->defaultSort('due_at');
    }
}
