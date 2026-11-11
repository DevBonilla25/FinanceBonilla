<?php

namespace App\Filament\Resources\PaymentPromises\Pages;

use App\Filament\Resources\PaymentPromises\PaymentPromiseResource;
use App\Models\Company;
use App\Models\Customer;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Validation\ValidationException;

class CreatePaymentPromise extends CreateRecord
{
    protected static string $resource = PaymentPromiseResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $company = Company::query()->find($data['company_id'] ?? null);
        $isValid = $company
            && Customer::query()->whereKey($data['customer_id'] ?? null)->where('company_id', $company->id)->exists()
            && (auth()->user()?->can('manage_companies') || auth()->user()?->companies()->whereKey($company->id)->exists());

        if (! $isValid) {
            throw ValidationException::withMessages(['company_id' => 'La empresa o el cliente no estan autorizados.']);
        }

        $data['collector_id'] = auth()->id();

        return $data;
    }
}
