<?php

namespace App\Actions\Collection;

use App\Actions\Collections\RegisterSupportedCollection;
use App\Enums\CollectionActionChannel;
use App\Enums\CollectionActionResult;
use App\Enums\CollectionPaymentMethod;
use App\Enums\PaymentPromiseEventType;
use App\Enums\PaymentPromiseStatus;
use App\Enums\PortfolioCutoffStatus;
use App\Models\CollectionAction;
use App\Models\PaymentPromise;
use App\Models\PortfolioCutoff;
use App\Models\PortfolioCutoffItem;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class RegisterCollectionAction
{
    public function __construct(private RegisterSupportedCollection $registerSupportedCollection) {}

    /**
     * @param  array{payment_method: CollectionPaymentMethod, application_mode?: string, selected_item_ids?: array<int, int|string>, allocations?: array<int, array{portfolio_cutoff_item_id: int, reported_amount: float|int|string}>, reference?: ?string, bank_name?: ?string, check_number?: ?string, check_due_date?: ?CarbonImmutable, evidence_path?: ?string}  $paymentDetails
     */
    public function handle(
        PortfolioCutoff $cutoff,
        ?PortfolioCutoffItem $item,
        User $collector,
        CollectionActionChannel $channel,
        CollectionActionResult $result,
        CarbonImmutable $managedAt,
        string $notes,
        ?CarbonImmutable $nextActionAt = null,
        ?float $reportedAmount = null,
        ?CarbonImmutable $promisedFor = null,
        ?float $promisedAmount = null,
        ?string $expectedPaymentMethod = null,
        ?array $paymentDetails = null,
    ): CollectionAction {
        if (! $collector->can('manage_collection_actions')) {
            throw new InvalidArgumentException('El usuario no tiene permiso para registrar gestiones de cobranza.');
        }

        if (! $collector->can('manage_companies') && ! $collector->companies()->whereKey($cutoff->company_id)->exists()) {
            throw new InvalidArgumentException('El usuario no tiene acceso a la empresa de este corte.');
        }

        if ($cutoff->assigned_to && $cutoff->assigned_to !== $collector->id && ! $collector->can('assign_cutoffs')) {
            throw new InvalidArgumentException('El corte está asignado a otro gestor.');
        }

        if ($item && $item->portfolio_cutoff_id !== $cutoff->id) {
            throw new InvalidArgumentException('El documento no pertenece al corte seleccionado.');
        }

        $maximumReportableAmount = (float) ($item?->balance_at_cutoff ?? $cutoff->pending_amount);

        if ($reportedAmount !== null && ($reportedAmount <= 0 || $reportedAmount > $maximumReportableAmount)) {
            throw new InvalidArgumentException('El valor reportado debe ser mayor que cero y no superar el saldo pendiente.');
        }

        if ($reportedAmount !== null && ! in_array($result, [CollectionActionResult::PaymentReported, CollectionActionResult::PartialPayment], true)) {
            throw new InvalidArgumentException('Solo se puede ingresar un valor cuando el resultado reporta un pago.');
        }

        $reportsPayment = in_array($result, [CollectionActionResult::PaymentReported, CollectionActionResult::PartialPayment], true);

        if ($reportsPayment && ($reportedAmount === null || $paymentDetails === null)) {
            throw new InvalidArgumentException('Un pago reportado requiere su forma de pago y las facturas respaldadas.');
        }

        if (! $reportsPayment && $paymentDetails !== null) {
            throw new InvalidArgumentException('Los datos del cobro solo aplican cuando la gestión reporta un pago.');
        }

        if ($result === CollectionActionResult::PaymentPromised) {
            if ($promisedFor === null || $promisedAmount === null) {
                throw new InvalidArgumentException('Una promesa de pago requiere fecha y valor prometido.');
            }

            if ($promisedFor->isBefore(today()) || $promisedAmount <= 0 || $promisedAmount > $maximumReportableAmount) {
                throw new InvalidArgumentException('La promesa debe tener una fecha vigente y un valor que no supere el saldo pendiente.');
            }
        } elseif ($promisedFor !== null || $promisedAmount !== null || $expectedPaymentMethod !== null) {
            throw new InvalidArgumentException('Los datos de promesa solo aplican cuando el resultado es Promesa de pago.');
        }

        return DB::transaction(function () use ($cutoff, $item, $collector, $channel, $result, $managedAt, $notes, $nextActionAt, $reportedAmount, $promisedFor, $promisedAmount, $expectedPaymentMethod, $paymentDetails): CollectionAction {
            $lockedCutoff = PortfolioCutoff::query()->lockForUpdate()->findOrFail($cutoff->id);
            $lockedItem = $item
                ? PortfolioCutoffItem::query()
                    ->whereBelongsTo($lockedCutoff, 'cutoff')
                    ->lockForUpdate()
                    ->findOrFail($item->id)
                : null;

            $reportedQuery = CollectionAction::query()->where('portfolio_cutoff_id', $lockedCutoff->id);

            if ($lockedItem) {
                $reportedQuery->where('portfolio_cutoff_item_id', $lockedItem->id);
            }

            $previouslyReported = (float) $reportedQuery->sum('reported_amount');
            $reportableBalance = (float) ($lockedItem?->balance_at_cutoff ?? $lockedCutoff->pending_amount);

            if ($reportedAmount !== null && ($previouslyReported + $reportedAmount) > $reportableBalance) {
                throw new InvalidArgumentException('El acumulado reportado no puede superar el saldo pendiente.');
            }

            $action = CollectionAction::query()->create([
                'company_id' => $lockedCutoff->company_id,
                'customer_id' => $lockedCutoff->customer_id,
                'portfolio_cutoff_id' => $lockedCutoff->id,
                'portfolio_cutoff_item_id' => $lockedItem?->id,
                'collector_id' => $collector->id,
                'channel' => $channel,
                'result' => $result,
                'notes' => $notes,
                'managed_at' => $managedAt,
                'next_action_at' => $nextActionAt,
                'reported_amount' => $reportedAmount,
            ]);

            if ($paymentDetails !== null && $reportedAmount !== null) {
                $this->registerSupportedCollection->handle(
                    cutoff: $lockedCutoff,
                    collector: $collector,
                    reportedAt: $managedAt,
                    reportedAmount: $reportedAmount,
                    paymentMethod: $paymentDetails['payment_method'],
                    allocations: $paymentDetails['allocations'] ?? [],
                    applicationMode: $paymentDetails['application_mode'] ?? 'selected',
                    selectedItemIds: $paymentDetails['selected_item_ids'] ?? [],
                    reference: $paymentDetails['reference'] ?? null,
                    bankName: $paymentDetails['bank_name'] ?? null,
                    checkNumber: $paymentDetails['check_number'] ?? null,
                    checkDueDate: $paymentDetails['check_due_date'] ?? null,
                    evidencePath: $paymentDetails['evidence_path'] ?? null,
                    notes: $notes,
                    collectionAction: $action,
                );
            }

            CollectionAction::query()
                ->where('portfolio_cutoff_id', $lockedCutoff->id)
                ->whereKeyNot($action->id)
                ->whereNotNull('next_action_at')
                ->whereNull('followed_up_at')
                ->update([
                    'followed_up_at' => $managedAt,
                    'followed_up_by_action_id' => $action->id,
                ]);

            if ($result === CollectionActionResult::PaymentPromised) {
                $promise = PaymentPromise::query()->create([
                    'company_id' => $lockedCutoff->company_id,
                    'customer_id' => $lockedCutoff->customer_id,
                    'portfolio_cutoff_id' => $lockedCutoff->id,
                    'collection_action_id' => $action->id,
                    'collector_id' => $collector->id,
                    'promised_for' => $promisedFor,
                    'promised_amount' => $promisedAmount,
                    'expected_payment_method' => $expectedPaymentMethod,
                    'status' => PaymentPromiseStatus::Pending,
                    'notes' => $notes,
                ]);

                $promise->events()->create([
                    'user_id' => $collector->id,
                    'type' => PaymentPromiseEventType::Created,
                    'new_status' => PaymentPromiseStatus::Pending->value,
                    'promised_for' => $promisedFor,
                    'promised_amount' => $promisedAmount,
                    'notes' => $notes,
                ]);
            }

            if ($lockedItem) {
                $reportedTotal = min(
                    (float) $lockedItem->balance_at_cutoff,
                    $previouslyReported + ($reportedAmount ?? 0),
                );

                $lockedItem->update([
                    'management_status' => match ($result) {
                        CollectionActionResult::PaymentPromised => 'promised',
                        CollectionActionResult::PaymentReported, CollectionActionResult::PartialPayment => 'payment_reported',
                        default => 'managed',
                    },
                    'reported_collected_amount' => $reportedTotal,
                ]);
            }

            $lockedCutoff->update([
                'status' => $lockedItem ? PortfolioCutoffStatus::InProgress : PortfolioCutoffStatus::Managed,
            ]);

            return $action;
        });
    }
}
