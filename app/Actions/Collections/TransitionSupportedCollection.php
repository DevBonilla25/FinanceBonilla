<?php

namespace App\Actions\Collections;

use App\Enums\CollectionVerificationStatus;
use App\Enums\PaymentPromiseStatus;
use App\Enums\PortfolioCutoffStatus;
use App\Enums\ReportedCollectionEventType;
use App\Models\PaymentPromise;
use App\Models\PortfolioCutoff;
use App\Models\PortfolioCutoffItem;
use App\Models\ReportedCollection;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class TransitionSupportedCollection
{
    public function handle(
        ReportedCollection $collection,
        User $actor,
        CollectionVerificationStatus $targetStatus,
        string $notes,
        ?float $confirmedAmount = null,
        ?string $depositReference = null,
        ?string $depositEvidencePath = null,
    ): ReportedCollection {
        if (! $actor->can('reconcile_collections')) {
            throw new InvalidArgumentException('El usuario no tiene permiso para verificar cobros.');
        }

        if (! $actor->can('manage_companies') && ! $actor->companies()->whereKey($collection->company_id)->exists()) {
            throw new InvalidArgumentException('El usuario no tiene acceso a la empresa de este cobro.');
        }

        if (blank($notes)) {
            throw new InvalidArgumentException('Debes registrar una observación para el cambio de estado.');
        }

        $allowed = [
            CollectionVerificationStatus::Pending->value => [CollectionVerificationStatus::Confirmed, CollectionVerificationStatus::PartiallyConfirmed, CollectionVerificationStatus::Rejected, CollectionVerificationStatus::Cancelled],
            CollectionVerificationStatus::CheckReceived->value => [CollectionVerificationStatus::CheckDeposited, CollectionVerificationStatus::Rejected, CollectionVerificationStatus::Cancelled],
            CollectionVerificationStatus::CheckDeposited->value => [CollectionVerificationStatus::CheckClearing, CollectionVerificationStatus::Confirmed, CollectionVerificationStatus::Rejected],
            CollectionVerificationStatus::CheckClearing->value => [CollectionVerificationStatus::Confirmed, CollectionVerificationStatus::PartiallyConfirmed, CollectionVerificationStatus::Rejected],
            CollectionVerificationStatus::PartiallyConfirmed->value => [CollectionVerificationStatus::Confirmed],
        ];

        if (! in_array($targetStatus, $allowed[$collection->verification_status->value] ?? [], true)) {
            throw new InvalidArgumentException('El cambio de estado solicitado no es válido.');
        }

        $isConfirmation = in_array($targetStatus, [CollectionVerificationStatus::Confirmed, CollectionVerificationStatus::PartiallyConfirmed], true);

        if ($isConfirmation && ($confirmedAmount === null || $confirmedAmount <= 0 || $confirmedAmount > (float) $collection->reported_amount)) {
            throw new InvalidArgumentException('El valor confirmado debe ser positivo y no superar el valor respaldado.');
        }

        if ($targetStatus === CollectionVerificationStatus::Confirmed && abs((float) $collection->reported_amount - (float) $confirmedAmount) >= 0.01) {
            throw new InvalidArgumentException('Para confirmar totalmente, el valor debe coincidir con el valor respaldado.');
        }

        if ($targetStatus === CollectionVerificationStatus::PartiallyConfirmed && (float) $confirmedAmount >= (float) $collection->reported_amount) {
            throw new InvalidArgumentException('La confirmación parcial debe ser menor al valor respaldado.');
        }

        if ($targetStatus === CollectionVerificationStatus::CheckDeposited
            && (blank($depositReference) || blank($depositEvidencePath))) {
            throw new InvalidArgumentException('El depósito del cheque requiere número de comprobante y respaldo.');
        }

        return DB::transaction(function () use ($collection, $actor, $targetStatus, $notes, $confirmedAmount, $depositReference, $depositEvidencePath, $isConfirmation): ReportedCollection {
            $lockedCollection = ReportedCollection::query()->with('allocations')->lockForUpdate()->findOrFail($collection->id);
            $previousStatus = $lockedCollection->verification_status;

            $updates = ['verification_status' => $targetStatus];

            if ($targetStatus === CollectionVerificationStatus::CheckDeposited) {
                $updates['deposited_at'] = now();
                $updates['deposit_reference'] = $depositReference;
                $updates['deposit_evidence_path'] = $depositEvidencePath;
            }

            if ($targetStatus === CollectionVerificationStatus::Confirmed) {
                $updates['cleared_at'] = now();
            }

            if ($isConfirmation) {
                $updates['confirmed_amount'] = $confirmedAmount;
                $updates['verified_by'] = $actor->id;
                $updates['verified_at'] = now();
                $this->applyConfirmation($lockedCollection, (float) $confirmedAmount);
            }

            $lockedCollection->update($updates);
            $lockedCollection->events()->create([
                'user_id' => $actor->id,
                'type' => $isConfirmation ? ReportedCollectionEventType::Confirmed : ($targetStatus === CollectionVerificationStatus::Rejected ? ReportedCollectionEventType::Rejected : ReportedCollectionEventType::StatusChanged),
                'previous_status' => $previousStatus,
                'new_status' => $targetStatus,
                'confirmed_amount' => $confirmedAmount,
                'notes' => $notes,
            ]);

            return $lockedCollection;
        });
    }

    private function applyConfirmation(ReportedCollection $collection, float $confirmedAmount): void
    {
        $remaining = $confirmedAmount;

        foreach ($collection->allocations as $allocation) {
            $allocationConfirmed = min($remaining, (float) $allocation->reported_amount);
            $item = PortfolioCutoffItem::query()->lockForUpdate()->findOrFail($allocation->portfolio_cutoff_item_id);
            $confirmedByOtherCollections = (float) $item->allocations()
                ->whereKeyNot($allocation->id)
                ->sum('confirmed_amount');

            if (($confirmedByOtherCollections + $allocationConfirmed) > ((float) $item->balance_at_cutoff + 0.009)) {
                throw new InvalidArgumentException('La confirmación supera el saldo disponible de una de las facturas.');
            }

            $allocation->update(['confirmed_amount' => $allocationConfirmed]);
            $remaining -= $allocationConfirmed;

            $confirmedForItem = (float) $item->allocations()->sum('confirmed_amount');
            $item->update([
                'confirmed_collected_amount' => min((float) $item->balance_at_cutoff, $confirmedForItem),
                'pending_amount' => max(0, (float) $item->balance_at_cutoff - $confirmedForItem),
                'management_status' => $confirmedForItem >= (float) $item->balance_at_cutoff ? 'paid' : 'partially_paid',
            ]);

            if ($remaining <= 0) {
                break;
            }
        }

        $cutoff = PortfolioCutoff::query()->lockForUpdate()->findOrFail($collection->portfolio_cutoff_id);
        $confirmedForCutoff = (float) $cutoff->items()->sum('confirmed_collected_amount');
        $cutoff->update([
            'confirmed_collected_amount' => min((float) $cutoff->total_amount, $confirmedForCutoff),
            'pending_amount' => max(0, (float) $cutoff->total_amount - $confirmedForCutoff),
            'status' => $confirmedForCutoff >= (float) $cutoff->total_amount
                ? PortfolioCutoffStatus::Reconciled
                : PortfolioCutoffStatus::PartiallyReconciled,
        ]);

        $remainingForPromises = $confirmedAmount;
        PaymentPromise::query()
            ->where('portfolio_cutoff_id', $cutoff->id)
            ->where('status', PaymentPromiseStatus::Pending)
            ->orderBy('promised_for')
            ->lockForUpdate()
            ->get()
            ->each(function (PaymentPromise $promise) use (&$remainingForPromises): void {
                if ($remainingForPromises <= 0) {
                    return;
                }

                $confirmed = min($remainingForPromises, (float) $promise->promised_amount);
                $promise->update([
                    'confirmed_amount' => $confirmed,
                    'status' => $confirmed >= (float) $promise->promised_amount ? PaymentPromiseStatus::Fulfilled : PaymentPromiseStatus::PartiallyFulfilled,
                    'fulfilled_at' => $confirmed >= (float) $promise->promised_amount ? now() : null,
                ]);
                $remainingForPromises -= $confirmed;
            });
    }
}
