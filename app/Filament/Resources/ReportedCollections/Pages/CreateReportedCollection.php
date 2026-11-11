<?php

namespace App\Filament\Resources\ReportedCollections\Pages;

use App\Actions\Collections\RegisterSupportedCollection;
use App\Enums\CollectionPaymentMethod;
use App\Filament\Resources\ReportedCollections\ReportedCollectionResource;
use App\Models\PortfolioCutoff;
use App\Models\ReportedCollection;
use Carbon\CarbonImmutable;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreateReportedCollection extends CreateRecord
{
    protected static string $resource = ReportedCollectionResource::class;

    protected function handleRecordCreation(array $data): Model
    {
        return app(RegisterSupportedCollection::class)->handle(
            cutoff: PortfolioCutoff::query()->findOrFail($data['portfolio_cutoff_id']),
            collector: auth()->user(),
            reportedAt: CarbonImmutable::parse($data['reported_at']),
            reportedAmount: (float) $data['reported_amount'],
            paymentMethod: CollectionPaymentMethod::from($data['payment_method']),
            applicationMode: $data['application_mode'],
            selectedItemIds: $data['selected_item_ids'] ?? [],
            reference: $data['reference'] ?? null,
            bankName: $data['bank_name'] ?? null,
            accountNumber: $data['account_number'] ?? null,
            checkNumber: $data['check_number'] ?? null,
            checkDueDate: filled($data['check_due_date'] ?? null) ? CarbonImmutable::parse($data['check_due_date']) : null,
            evidencePath: $data['evidence_path'] ?? null,
            notes: $data['notes'] ?? null,
            replacementOf: filled($data['replacement_of_id'] ?? null) ? ReportedCollection::query()->findOrFail($data['replacement_of_id']) : null,
        );
    }
}
