<?php

namespace App\Filament\Resources\ReportedCollections\Pages;

use App\Filament\Resources\ReportedCollections\ReportedCollectionResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditReportedCollection extends EditRecord
{
    protected static string $resource = ReportedCollectionResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
