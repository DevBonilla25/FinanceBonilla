<?php

namespace App\Filament\Resources\PortfolioCutoffs\Pages;

use App\Filament\Resources\PortfolioCutoffs\PortfolioCutoffResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditPortfolioCutoff extends EditRecord
{
    protected static string $resource = PortfolioCutoffResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
