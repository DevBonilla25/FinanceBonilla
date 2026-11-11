<?php

namespace App\Actions\Portfolio;

use App\Enums\DocumentType;
use App\Enums\PortfolioCutoffStatus;
use App\Models\Company;
use App\Models\Customer;
use App\Models\PortfolioCutoff;
use App\Models\ReceivableDocument;
use App\Models\User;
use App\Services\Morfeus\MorfeusLivePortfolio;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class CreatePortfolioCutoffAction
{
    public function __construct(private readonly MorfeusLivePortfolio $portfolio) {}

    public function handleFromMorfeus(
        Company $company,
        int $customerCode,
        User $creator,
        CarbonImmutable $cutoffDate,
        ?User $assignee = null,
        ?string $notes = null,
        ?string $search = null,
        array $filters = [],
    ): PortfolioCutoff {
        $this->validateAccess($company, $creator, $assignee);
        $snapshot = $this->portfolio->customerSnapshot($company, $customerCode, $cutoffDate, $search, $filters);

        if ($snapshot->isEmpty()) {
            throw new InvalidArgumentException('El cliente no tiene documentos pendientes para la fecha seleccionada.');
        }

        return DB::transaction(function () use ($company, $creator, $cutoffDate, $assignee, $notes, $snapshot): PortfolioCutoff {
            $customerData = $snapshot->first();
            $customer = Customer::query()->updateOrCreate(
                ['company_id' => $company->id, 'morfeus_id' => $customerData['customer_code']],
                [
                    'identification' => $customerData['customer_identification'] ?: null,
                    'name' => $customerData['customer_name'],
                    'business_name' => $customerData['customer_business_name'] ?: null,
                    'synced_at' => now(),
                ],
            );

            $documents = $snapshot->map(function (array $item) use ($company, $customer): ReceivableDocument {
                return ReceivableDocument::query()->updateOrCreate(
                    ['company_id' => $company->id, 'source_type' => DocumentType::Invoice->value, 'morfeus_id' => $item['id']],
                    [
                        'customer_id' => $customer->id,
                        'document_number' => $item['document_number'],
                        'issued_at' => $item['issued_at'],
                        'due_at' => $item['due_at'],
                        'original_amount' => $item['original_amount'],
                        'current_balance' => $item['current_balance'],
                        'morfeus_point_of_sale_id' => $item['point_of_sale_id'],
                        'source_status' => $item['source_status'],
                        'synced_at' => now(),
                    ],
                );
            });

            return $this->createCutoff($company, $customer, $creator, $cutoffDate, $assignee, $notes, $documents);
        });
    }

    public function handle(
        Company $company,
        Customer $customer,
        User $creator,
        CarbonImmutable $cutoffDate,
        ?User $assignee = null,
        ?string $notes = null,
    ): PortfolioCutoff {
        if ($customer->company_id !== $company->id) {
            throw new InvalidArgumentException('El cliente no pertenece a la empresa seleccionada.');
        }

        $this->validateAccess($company, $creator, $assignee);

        $documents = ReceivableDocument::query()
            ->whereBelongsTo($company)
            ->whereBelongsTo($customer)
            ->where('issued_at', '<=', $cutoffDate->endOfDay())
            ->where('current_balance', '>', 0)
            ->oldest('due_at')
            ->orderBy('id')
            ->get();

        if ($documents->isEmpty()) {
            throw new InvalidArgumentException('El cliente no tiene documentos pendientes para la fecha seleccionada.');
        }

        return DB::transaction(fn (): PortfolioCutoff => $this->createCutoff($company, $customer, $creator, $cutoffDate, $assignee, $notes, $documents));
    }

    private function createCutoff(Company $company, Customer $customer, User $creator, CarbonImmutable $cutoffDate, ?User $assignee, ?string $notes, iterable $documents): PortfolioCutoff
    {
        $lockedCompany = Company::query()->lockForUpdate()->findOrFail($company->id);
        $nextSequence = ((int) $lockedCompany->portfolio_cutoff_sequence) + 1;

        $lockedCompany->forceFill(['portfolio_cutoff_sequence' => $nextSequence])->save();

        $documents = collect($documents);
        $totalCents = $documents->sum(fn (ReceivableDocument $document): int => $this->toCents($document->current_balance));
        $overdueCents = $documents
            ->filter(fn (ReceivableDocument $document): bool => $document->due_at?->startOfDay()->lt($cutoffDate->startOfDay()) ?? false)
            ->sum(fn (ReceivableDocument $document): int => $this->toCents($document->current_balance));

        $cutoff = PortfolioCutoff::query()->create([
            'company_id' => $company->id,
            'customer_id' => $customer->id,
            'created_by' => $creator->id,
            'assigned_to' => $assignee?->id,
            'number' => sprintf('COR-%04d', $nextSequence),
            'cutoff_date' => $cutoffDate,
            'status' => $assignee ? PortfolioCutoffStatus::Assigned : PortfolioCutoffStatus::Draft,
            'total_amount' => $totalCents / 100,
            'overdue_amount' => $overdueCents / 100,
            'not_due_amount' => ($totalCents - $overdueCents) / 100,
            'pending_amount' => $totalCents / 100,
            'notes' => $notes,
            'assigned_at' => $assignee ? now() : null,
        ]);

        foreach ($documents as $document) {
            $daysOverdue = $document->due_at
                ? max(0, (int) $document->due_at->startOfDay()->diffInDays($cutoffDate->startOfDay(), false))
                : 0;

            $cutoff->items()->create([
                'receivable_document_id' => $document->id,
                'document_number' => $document->document_number,
                'issued_at' => $document->issued_at,
                'due_at' => $document->due_at,
                'original_amount' => $document->original_amount,
                'balance_at_cutoff' => $document->current_balance,
                'days_overdue' => $daysOverdue,
                'aging_bucket' => $this->agingBucket($daysOverdue),
                'pending_amount' => $document->current_balance,
            ]);
        }

        return $cutoff->load('items');
    }

    private function validateAccess(Company $company, User $creator, ?User $assignee): void
    {
        if (! $creator->can('manage_companies') && ! $creator->companies()->whereKey($company->id)->exists()) {
            throw new InvalidArgumentException('El usuario no tiene acceso a la empresa seleccionada.');
        }

        if ($assignee && ! $assignee->companies()->whereKey($company->id)->exists()) {
            throw new InvalidArgumentException('El gestor no pertenece a la empresa seleccionada.');
        }
    }

    private function toCents(string|int|float $amount): int
    {
        return (int) round((float) $amount * 100);
    }

    private function agingBucket(int $daysOverdue): string
    {
        return match (true) {
            $daysOverdue === 0 => 'not_due',
            $daysOverdue <= 30 => '1_30',
            $daysOverdue <= 60 => '31_60',
            $daysOverdue <= 90 => '61_90',
            $daysOverdue <= 120 => '91_120',
            default => 'over_120',
        };
    }
}
