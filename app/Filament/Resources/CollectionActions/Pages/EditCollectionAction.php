<?php

namespace App\Filament\Resources\CollectionActions\Pages;

use App\Filament\Resources\CollectionActions\CollectionActionResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditCollectionAction extends EditRecord
{
    protected static string $resource = CollectionActionResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
