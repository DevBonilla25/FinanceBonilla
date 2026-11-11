<?php

namespace App\Filament\Resources\PaymentPromises\Pages;

use App\Filament\Resources\PaymentPromises\PaymentPromiseResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditPaymentPromise extends EditRecord
{
    protected static string $resource = PaymentPromiseResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
