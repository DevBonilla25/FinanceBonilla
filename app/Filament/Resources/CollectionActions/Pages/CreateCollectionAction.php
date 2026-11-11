<?php

namespace App\Filament\Resources\CollectionActions\Pages;

use App\Filament\Resources\CollectionActions\CollectionActionResource;
use App\Models\Company;
use App\Models\Customer;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Validation\ValidationException;

class CreateCollectionAction extends CreateRecord
{
    protected static string $resource = CollectionActionResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $this->validateCompanyScope($data);
        $data['collector_id'] = auth()->id();

        return $data;
    }

    private function validateCompanyScope(array $data): void
    {
        $company = Company::query()->find($data['company_id'] ?? null);
        $customerBelongsToCompany = Customer::query()
            ->whereKey($data['customer_id'] ?? null)
            ->where('company_id', $company?->id)
            ->exists();
        $userHasAccess = auth()->user()?->can('manage_companies')
            || auth()->user()?->companies()->whereKey($company?->id)->exists();

        if (! $company || ! $customerBelongsToCompany || ! $userHasAccess) {
            throw ValidationException::withMessages(['company_id' => 'La empresa o el cliente no estan autorizados.']);
        }
    }
}
