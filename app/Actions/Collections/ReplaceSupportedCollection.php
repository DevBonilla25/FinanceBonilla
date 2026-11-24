<?php

namespace App\Actions\Collections;

use App\Enums\CollectionVerificationStatus;
use App\Models\PortfolioCutoff;
use App\Models\PortfolioCutoffItem;
use App\Models\ReportedCollection;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class ReplaceSupportedCollection
{
    public function __construct(private RegisterSupportedCollection $registerSupportedCollection) {}

    public function handle(
        ReportedCollection $collection,
        User $supervisor,
        float $correctedAmount,
        string $reason,
    ): ReportedCollection {
        if (! $supervisor->can('reconcile_collections')) {
            throw new InvalidArgumentException('El usuario no tiene permiso para corregir cobros.');
        }

        if (blank($reason)) {
            throw new InvalidArgumentException('Debes indicar el motivo de la corrección.');
        }

        if ($correctedAmount <= 0) {
            throw new InvalidArgumentException('El valor corregido debe ser mayor que cero.');
        }

        return DB::transaction(function () use ($collection, $supervisor, $correctedAmount, $reason): ReportedCollection {
            $original = ReportedCollection::query()
                ->with(['cutoff', 'collector', 'collectionAction'])
                ->lockForUpdate()
                ->findOrFail($collection->id);

            if ($original->cutoff === null || $original->payment_method === null) {
                throw new InvalidArgumentException('El cobro no tiene la información necesaria para corregirlo.');
            }

            if ((float) $original->confirmed_amount > 0
                || in_array($original->verification_status, [CollectionVerificationStatus::Confirmed, CollectionVerificationStatus::PartiallyConfirmed, CollectionVerificationStatus::Cancelled, CollectionVerificationStatus::Replaced], true)
                || $original->replacement()->exists()) {
                throw new InvalidArgumentException('Solo se pueden corregir cobros no confirmados y que no hayan sido reemplazados.');
            }

            $reportedByOtherCollections = (float) $original->cutoff->reportedCollections()
                ->active()
                ->whereKeyNot($original->id)
                ->sum('reported_amount');

            if (($reportedByOtherCollections + $correctedAmount) > ((float) $original->cutoff->pending_amount + 0.009)) {
                throw new InvalidArgumentException('El valor corregido supera el saldo disponible del corte.');
            }

            $replacement = $this->registerSupportedCollection->handle(
                cutoff: $original->cutoff,
                collector: $original->collector,
                reportedAt: CarbonImmutable::now(),
                reportedAmount: $correctedAmount,
                paymentMethod: $original->payment_method,
                applicationMode: 'automatic',
                reference: $original->reference,
                bankName: $original->bank_name,
                accountNumber: $original->account_number,
                checkNumber: $original->check_number,
                checkDueDate: $original->check_due_date === null ? null : CarbonImmutable::instance($original->check_due_date),
                evidencePath: $original->evidence_path,
                notes: $reason,
                replacementOf: $original,
                collectionAction: $original->collectionAction,
                authorizedBy: $supervisor,
            );

            $original->collectionAction?->update(['reported_amount' => $correctedAmount]);

            $this->refreshReportedAmounts($original->cutoff);

            return $replacement;
        });
    }

    private function refreshReportedAmounts(PortfolioCutoff $cutoff): void
    {
        PortfolioCutoffItem::query()
            ->whereBelongsTo($cutoff, 'cutoff')
            ->get()
            ->each(function (PortfolioCutoffItem $item): void {
                $reportedAmount = (float) $item->allocations()
                    ->whereHas('reportedCollection', fn (Builder $query): Builder => $query->active())
                    ->sum('reported_amount');

                $item->update([
                    'reported_collected_amount' => min((float) $item->balance_at_cutoff, $reportedAmount),
                    'management_status' => $reportedAmount > 0
                        ? 'payment_reported'
                        : ($item->management_status === 'payment_reported' ? 'managed' : $item->management_status),
                ]);
            });
    }
}
