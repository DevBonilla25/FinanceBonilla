<?php

namespace App\Filament\Resources\PaymentPromises\Pages;

use App\Filament\Resources\PaymentPromises\PaymentPromiseResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListPaymentPromises extends ListRecords
{
    protected static string $resource = PaymentPromiseResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
