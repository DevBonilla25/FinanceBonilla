<?php

namespace App\Actions\PaymentPromises;

use App\Enums\PaymentPromiseEventType;
use App\Enums\PaymentPromiseStatus;
use App\Models\PaymentPromise;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;

class ReprogramPaymentPromise
{
    public function handle(
        PaymentPromise $promise,
        User $actor,
        CarbonImmutable $promisedFor,
        float $promisedAmount,
        string $notes,
        ?string $expectedPaymentMethod = null,
    ): PaymentPromise {
        $this->authorize($promise, $actor);

        if ($promisedFor->isBefore(today()) || $promisedAmount <= 0 || blank($notes)) {
            throw new InvalidArgumentException('La nueva fecha debe estar vigente y el valor debe ser mayor que cero.');
        }

        if ($expectedPaymentMethod !== null && Str::length($expectedPaymentMethod) > 50) {
            throw new InvalidArgumentException('La forma de pago esperada no puede superar 50 caracteres.');
        }

        return DB::transaction(function () use ($promise, $actor, $promisedFor, $promisedAmount, $notes, $expectedPaymentMethod): PaymentPromise {
            $lockedPromise = PaymentPromise::query()->lockForUpdate()->findOrFail($promise->id);

            if ($lockedPromise->status !== PaymentPromiseStatus::Pending || $lockedPromise->rescheduledTo()->exists()) {
                throw new InvalidArgumentException('Solo se pueden reprogramar promesas pendientes que no hayan sido reprogramadas.');
            }

            if ($lockedPromise->cutoff && $promisedAmount > (float) $lockedPromise->cutoff->pending_amount) {
                throw new InvalidArgumentException('El valor prometido no puede superar el saldo pendiente del corte.');
            }

            $newPromise = PaymentPromise::query()->create([
                'company_id' => $lockedPromise->company_id,
                'customer_id' => $lockedPromise->customer_id,
                'portfolio_cutoff_id' => $lockedPromise->portfolio_cutoff_id,
                'collection_action_id' => $lockedPromise->collection_action_id,
                'rescheduled_from_id' => $lockedPromise->id,
                'collector_id' => $lockedPromise->collector_id,
                'promised_for' => $promisedFor,
                'promised_amount' => $promisedAmount,
                'expected_payment_method' => $expectedPaymentMethod,
                'status' => PaymentPromiseStatus::Pending,
                'notes' => $notes,
            ]);

            $lockedPromise->update(['status' => PaymentPromiseStatus::Rescheduled]);
            $lockedPromise->events()->create([
                'user_id' => $actor->id,
                'type' => PaymentPromiseEventType::Rescheduled,
                'previous_status' => PaymentPromiseStatus::Pending->value,
                'new_status' => PaymentPromiseStatus::Rescheduled->value,
                'promised_for' => $lockedPromise->promised_for,
                'promised_amount' => $lockedPromise->promised_amount,
                'notes' => $notes,
            ]);
            $newPromise->events()->create([
                'user_id' => $actor->id,
                'type' => PaymentPromiseEventType::RescheduledFrom,
                'new_status' => PaymentPromiseStatus::Pending->value,
                'promised_for' => $promisedFor,
                'promised_amount' => $promisedAmount,
                'notes' => $notes,
            ]);

            return $newPromise;
        });
    }

    private function authorize(PaymentPromise $promise, User $actor): void
    {
        if (! $actor->can('manage_payment_promises')) {
            throw new InvalidArgumentException('El usuario no tiene permiso para gestionar promesas de pago.');
        }

        if (! $actor->can('manage_companies') && ! $actor->companies()->whereKey($promise->company_id)->exists()) {
            throw new InvalidArgumentException('El usuario no tiene acceso a la empresa de esta promesa.');
        }

        if ($promise->collector_id !== $actor->id && ! $actor->can('assign_cutoffs')) {
            throw new InvalidArgumentException('La promesa pertenece a otro gestor.');
        }
    }
}
