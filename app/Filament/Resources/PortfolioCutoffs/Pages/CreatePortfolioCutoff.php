<?php

namespace App\Filament\Resources\PortfolioCutoffs\Pages;

use App\Actions\Portfolio\CreatePortfolioCutoffAction;
use App\Filament\Resources\PortfolioCutoffs\PortfolioCutoffResource;
use App\Models\Company;
use App\Models\Customer;
use App\Models\User;
use Carbon\CarbonImmutable;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreatePortfolioCutoff extends CreateRecord
{
    protected static string $resource = PortfolioCutoffResource::class;

    protected function handleRecordCreation(array $data): Model
    {
        return app(CreatePortfolioCutoffAction::class)->handle(
            Company::query()->findOrFail($data['company_id']),
            Customer::query()->findOrFail($data['customer_id']),
            auth()->user(),
            CarbonImmutable::parse($data['cutoff_date']),
            isset($data['assigned_to']) ? User::query()->findOrFail($data['assigned_to']) : null,
            $data['notes'] ?? null,
        );
    }
}
