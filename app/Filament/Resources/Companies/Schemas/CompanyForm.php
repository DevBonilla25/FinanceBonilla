<?php

namespace App\Filament\Resources\Companies\Schemas;

use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class CompanyForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')->label('Nombre')->required()->maxLength(255),
                TextInput::make('code')->label('Codigo')->required()->alphaDash()->unique(ignoreRecord: true),
                TextInput::make('morfeus_connection')->label('Conexion configurada')->required(),
                Toggle::make('is_active')->label('Activa')->default(true),
            ]);
    }
}
