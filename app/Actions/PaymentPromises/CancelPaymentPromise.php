<?php

namespace App\Actions\PaymentPromises;

use App\Enums\PaymentPromiseEventType;
use App\Enums\PaymentPromiseStatus;
use App\Models\PaymentPromise;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class CancelPaymentPromise
{
    public function handle(PaymentPromise $promise, User $actor, string $notes): PaymentPromise
    {
        $this->authorize($promise, $actor);

        if (blank($notes)) {
            throw new InvalidArgumentException('Debes indicar el motivo de cancelación.');
        }

        return DB::transaction(function () use ($promise, $actor, $notes): PaymentPromise {
            $lockedPromise = PaymentPromise::query()->lockForUpdate()->findOrFail($promise->id);

            if ($lockedPromise->status !== PaymentPromiseStatus::Pending) {
                throw new InvalidArgumentException('Solo se pueden cancelar promesas pendientes.');
            }

            $lockedPromise->update(['status' => PaymentPromiseStatus::Cancelled]);
            $lockedPromise->events()->create([
                'user_id' => $actor->id,
                'type' => PaymentPromiseEventType::Cancelled,
                'previous_status' => PaymentPromiseStatus::Pending->value,
                'new_status' => PaymentPromiseStatus::Cancelled->value,
                'promised_for' => $lockedPromise->promised_for,
                'promised_amount' => $lockedPromise->promised_amount,
                'notes' => $notes,
            ]);

            return $lockedPromise;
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
