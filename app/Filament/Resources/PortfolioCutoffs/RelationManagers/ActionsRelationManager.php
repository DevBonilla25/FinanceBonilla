<?php

namespace App\Filament\Resources\PortfolioCutoffs\RelationManagers;

use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class ActionsRelationManager extends RelationManager
{
    protected static string $relationship = 'actions';

    public static function canViewForRecord(Model $ownerRecord, string $pageClass): bool
    {
        $user = auth()->user();

        return $user?->can('manage_companies')
            || $user?->companies()->whereKey($ownerRecord->company_id)->exists();
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('notes')
            ->columns([
                TextColumn::make('managed_at')->label('Fecha')->dateTime('d/m/Y H:i')->sortable(),
                TextColumn::make('collector.name')->label('Gestor')->sortable(),
                TextColumn::make('channel')->label('Canal')->badge(),
                TextColumn::make('result')->label('Resultado')->badge(),
                TextColumn::make('reported_amount')->label('Valor reportado')->money('USD')->placeholder('—'),
                TextColumn::make('next_action_at')->label('Próximo seguimiento')->dateTime('d/m/Y H:i')->placeholder('—'),
                TextColumn::make('notes')->label('Detalle')->wrap()->searchable(),
            ])
            ->filters([
                //
            ])
            ->defaultSort('managed_at', 'desc');
    }
}
