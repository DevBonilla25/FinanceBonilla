<?php

namespace App\Filament\Resources\ReportedCollections\Pages;

use App\Filament\Resources\ReportedCollections\ReportedCollectionResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListReportedCollections extends ListRecords
{
    protected static string $resource = ReportedCollectionResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
