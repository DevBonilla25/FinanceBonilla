<?php

namespace App\Filament\Resources\CollectionActions\Pages;

use App\Filament\Resources\CollectionActions\CollectionActionResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListCollectionActions extends ListRecords
{
    protected static string $resource = CollectionActionResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
