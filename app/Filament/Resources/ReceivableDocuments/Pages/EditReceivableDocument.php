<?php

namespace App\Filament\Resources\ReceivableDocuments\Pages;

use App\Filament\Resources\ReceivableDocuments\ReceivableDocumentResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditReceivableDocument extends EditRecord
{
    protected static string $resource = ReceivableDocumentResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
