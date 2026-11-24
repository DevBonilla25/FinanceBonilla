<?php

namespace App\Actions\Collections;

use App\Enums\CollectionPaymentMethod;
use App\Enums\CollectionVerificationStatus;
use App\Enums\ReportedCollectionEventType;
use App\Models\CollectionAction;
use App\Models\PortfolioCutoff;
use App\Models\PortfolioCutoffItem;
use App\Models\ReportedCollection;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class RegisterSupportedCollection
{
    /**
     * @param  array<int, array{portfolio_cutoff_item_id: int, reported_amount: float|int|string}>  $allocations
     * @param  array<int, int|string>  $selectedItemIds
     */
    public function handle(
        PortfolioCutoff $cutoff,
        User $collector,
        CarbonImmutable $reportedAt,
        float $reportedAmount,
        CollectionPaymentMethod $paymentMethod,
        array $allocations = [],
        string $applicationMode = 'selected',
        array $selectedItemIds = [],
        ?string $reference = null,
        ?string $bankName = null,
        ?string $accountNumber = null,
        ?string $checkNumber = null,
        ?CarbonImmutable $checkDueDate = null,
        ?string $evidencePath = null,
        ?string $notes = null,
        ?ReportedCollection $replacementOf = null,
        ?CollectionAction $collectionAction = null,
        ?User $authorizedBy = null,
    ): ReportedCollection {
        $actor = $authorizedBy ?? $collector;

        if ($replacementOf === null && ! $collector->can('report_collections')) {
            throw new InvalidArgumentException('El usuario no tiene permiso para respaldar cobros.');
        }

        if ($replacementOf !== null && ! $actor->can('reconcile_collections')) {
            throw new InvalidArgumentException('El usuario no tiene permiso para corregir cobros.');
        }

        if (! $actor->can('manage_companies') && ! $actor->companies()->whereKey($cutoff->company_id)->exists()) {
            throw new InvalidArgumentException('El usuario no tiene acceso a la empresa del corte.');
        }

        if ($replacementOf === null && $cutoff->assigned_to && $cutoff->assigned_to !== $collector->id && ! $collector->can('assign_cutoffs')) {
            throw new InvalidArgumentException('El corte pertenece a otro gestor.');
        }

        if ($collectionAction && ($collectionAction->portfolio_cutoff_id !== $cutoff->id
            || $collectionAction->collector_id !== $collector->id)) {
            throw new InvalidArgumentException('La gestión no corresponde al corte o al gestor del cobro.');
        }

        if ($reportedAmount <= 0) {
            throw new InvalidArgumentException('El cobro debe tener un valor mayor que cero.');
        }

        if ($allocations === []) {
            $allocations = $this->resolveAllocations($cutoff, $reportedAmount, $applicationMode, $selectedItemIds);
        }

        if (in_array($paymentMethod, [CollectionPaymentMethod::Transfer, CollectionPaymentMethod::Deposit], true)
            && (blank($reference) || blank($bankName) || blank($evidencePath))) {
            throw new InvalidArgumentException('Las transferencias y depósitos requieren banco, comprobante y respaldo.');
        }

        if ($paymentMethod === CollectionPaymentMethod::Check && (blank($bankName) || blank($checkNumber) || $checkDueDate === null)) {
            throw new InvalidArgumentException('El cheque requiere banco, número y fecha de cobro.');
        }

        $itemIds = collect($allocations)->pluck('portfolio_cutoff_item_id');
        $allocatedAmount = collect($allocations)->sum(fn (array $allocation): float => (float) $allocation['reported_amount']);

        if ($itemIds->duplicates()->isNotEmpty() || $allocatedAmount <= 0 || abs($allocatedAmount - $reportedAmount) >= 0.01) {
            throw new InvalidArgumentException('Las facturas no pueden repetirse y su suma debe coincidir con el valor respaldado.');
        }

        $items = PortfolioCutoffItem::query()->whereBelongsTo($cutoff, 'cutoff')->whereKey($itemIds)->get()->keyBy('id');

        if ($items->count() !== $itemIds->count()) {
            throw new InvalidArgumentException('Una de las facturas no pertenece al corte seleccionado.');
        }

        foreach ($allocations as $allocation) {
            $amount = (float) $allocation['reported_amount'];
            $item = $items->get($allocation['portfolio_cutoff_item_id']);

            if ($amount <= 0 || $amount > (float) $item->pending_amount) {
                throw new InvalidArgumentException('El valor asignado debe ser positivo y no superar el pendiente de la factura.');
            }
        }

        if ($replacementOf && ($replacementOf->customer_id !== $cutoff->customer_id
            || $replacementOf->company_id !== $cutoff->company_id
            || (float) $replacementOf->confirmed_amount > 0
            || ! in_array($replacementOf->verification_status, [CollectionVerificationStatus::Pending, CollectionVerificationStatus::CheckReceived, CollectionVerificationStatus::CheckDeposited, CollectionVerificationStatus::CheckClearing, CollectionVerificationStatus::NotFound, CollectionVerificationStatus::Rejected], true)
            || ReportedCollection::query()->where('replacement_of_id', $replacementOf->id)->exists())) {
            throw new InvalidArgumentException('El cobro reemplazado no es válido o ya fue reemplazado.');
        }

        return DB::transaction(function () use ($cutoff, $collector, $reportedAt, $reportedAmount, $paymentMethod, $allocations, $reference, $bankName, $accountNumber, $checkNumber, $checkDueDate, $evidencePath, $notes, $replacementOf, $collectionAction, $actor): ReportedCollection {
            $status = $paymentMethod === CollectionPaymentMethod::Check
                ? CollectionVerificationStatus::CheckReceived
                : CollectionVerificationStatus::Pending;

            $collection = ReportedCollection::query()->create([
                'company_id' => $cutoff->company_id,
                'customer_id' => $cutoff->customer_id,
                'portfolio_cutoff_id' => $cutoff->id,
                'collector_id' => $collector->id,
                'collection_action_id' => $collectionAction?->id,
                'replacement_of_id' => $replacementOf?->id,
                'reported_at' => $reportedAt,
                'reported_amount' => $reportedAmount,
                'payment_method' => $paymentMethod,
                'bank_name' => $bankName,
                'account_number' => $accountNumber,
                'reference' => $reference,
                'check_number' => $checkNumber,
                'check_due_date' => $checkDueDate,
                'evidence_path' => $evidencePath,
                'verification_status' => $status,
                'notes' => $notes,
            ]);

            foreach ($allocations as $allocation) {
                $collection->allocations()->create([
                    'portfolio_cutoff_item_id' => $allocation['portfolio_cutoff_item_id'],
                    'reported_amount' => $allocation['reported_amount'],
                ]);
            }

            $collection->events()->create([
                'user_id' => $actor->id,
                'type' => ReportedCollectionEventType::Supported,
                'new_status' => $status,
                'notes' => $notes,
            ]);

            if ($replacementOf) {
                $previousStatus = $replacementOf->verification_status;
                $replacementOf->update(['verification_status' => CollectionVerificationStatus::Replaced]);
                $replacementOf->events()->create([
                    'user_id' => $actor->id,
                    'type' => ReportedCollectionEventType::Replaced,
                    'previous_status' => $previousStatus,
                    'new_status' => CollectionVerificationStatus::Replaced,
                    'notes' => 'Reemplazado por respaldo #'.$collection->id,
                ]);
            }

            return $collection->refresh();
        });
    }

    /**
     * @param  array<int, int|string>  $selectedItemIds
     * @return array<int, array{portfolio_cutoff_item_id: int, reported_amount: float}>
     */
    private function resolveAllocations(PortfolioCutoff $cutoff, float $reportedAmount, string $applicationMode, array $selectedItemIds): array
    {
        if (! in_array($applicationMode, ['full_cutoff', 'automatic', 'selected'], true)) {
            throw new InvalidArgumentException('La forma de aplicar el pago no es válida.');
        }

        $itemsQuery = PortfolioCutoffItem::query()
            ->whereBelongsTo($cutoff, 'cutoff')
            ->where('pending_amount', '>', 0)
            ->orderBy('due_at')
            ->orderBy('id');

        if ($applicationMode === 'selected') {
            $selectedItemIds = collect($selectedItemIds)->map(fn (int|string $id): int => (int) $id)->unique()->values()->all();

            if ($selectedItemIds === []) {
                throw new InvalidArgumentException('Debes seleccionar al menos una factura.');
            }

            $itemsQuery->whereKey($selectedItemIds);
        }

        $items = $itemsQuery->get();

        if ($applicationMode === 'selected' && $items->count() !== count($selectedItemIds)) {
            throw new InvalidArgumentException('Una de las facturas seleccionadas no pertenece al corte.');
        }

        $availableAmount = (float) $items->sum('pending_amount');

        if ($items->isEmpty() || $reportedAmount > ($availableAmount + 0.009)) {
            throw new InvalidArgumentException('El valor recibido supera el saldo disponible de las facturas seleccionadas.');
        }

        if ($applicationMode === 'full_cutoff' && abs($availableAmount - $reportedAmount) >= 0.01) {
            throw new InvalidArgumentException('Para pagar todo el corte, el valor recibido debe coincidir con el saldo pendiente.');
        }

        $remainingAmount = $reportedAmount;
        $allocations = [];

        foreach ($items as $item) {
            if ($remainingAmount < 0.01) {
                break;
            }

            $appliedAmount = min($remainingAmount, (float) $item->pending_amount);
            $allocations[] = [
                'portfolio_cutoff_item_id' => $item->id,
                'reported_amount' => round($appliedAmount, 2),
            ];
            $remainingAmount = round($remainingAmount - $appliedAmount, 2);
        }

        if ($remainingAmount >= 0.01) {
            throw new InvalidArgumentException('No fue posible distribuir completamente el valor recibido.');
        }

        return $allocations;
    }
}
