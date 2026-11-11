<?php

namespace App\Filament\Resources\PortfolioCutoffs\Pages;

use App\Filament\Resources\PortfolioCutoffs\PortfolioCutoffResource;
use Filament\Resources\Pages\ListRecords;

class ListPortfolioCutoffs extends ListRecords
{
    protected static string $resource = PortfolioCutoffResource::class;

    protected function getHeaderActions(): array
    {
        return [];
    }
}
