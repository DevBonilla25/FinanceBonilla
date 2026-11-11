<?php

namespace App\Filament\Resources\Companies\Tables;

use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class CompaniesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->label('Empresa')->searchable()->sortable(),
                TextColumn::make('code')->label('Codigo')->searchable(),
                TextColumn::make('morfeus_connection')->label('Conexion'),
                IconColumn::make('is_active')->label('Activa')->boolean(),
                TextColumn::make('last_synced_at')->label('Ultima sincronizacion')->dateTime('d/m/Y H:i')->placeholder('Nunca'),
            ])
            ->recordActions([
                EditAction::make(),
            ]);
    }
}
