<?php

namespace Tests\Feature\Actions\PaymentPromises;

use App\Actions\PaymentPromises\CancelPaymentPromise;
use App\Actions\PaymentPromises\ReprogramPaymentPromise;
use App\Enums\PaymentPromiseEventType;
use App\Enums\PaymentPromiseStatus;
use App\Enums\PortfolioCutoffStatus;
use App\Models\Company;
use App\Models\Customer;
use App\Models\PaymentPromise;
use App\Models\PortfolioCutoff;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use InvalidArgumentException;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class ManagePaymentPromiseTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_reprograms_a_pending_promise_without_overwriting_its_history(): void
    {
        $this->travelTo('2026-11-10 08:00:00');
        [$promise, $collector] = $this->pendingPromise();

        $newPromise = app(ReprogramPaymentPromise::class)->handle(
            promise: $promise,
            actor: $collector,
            promisedFor: CarbonImmutable::parse('2026-11-20'),
            promisedAmount: 80,
            notes: 'Cliente solicita una nueva fecha.',
            expectedPaymentMethod: 'Transferencia',
        );

        $this->assertSame(PaymentPromiseStatus::Rescheduled, $promise->fresh()->status);
        $this->assertSame($promise->id, $newPromise->rescheduled_from_id);
        $this->assertSame(PaymentPromiseStatus::Pending, $newPromise->status);
        $this->assertSame('2026-11-20', $newPromise->promised_for->toDateString());
        $this->assertSame('80.00', $newPromise->promised_amount);
        $this->assertSame(PaymentPromiseEventType::Rescheduled, $promise->events()->sole()->type);
        $this->assertSame(PaymentPromiseEventType::RescheduledFrom, $newPromise->events()->sole()->type);
    }

    public function test_cancels_a_pending_promise_and_records_the_reason(): void
    {
        [$promise, $collector] = $this->pendingPromise();

        $cancelledPromise = app(CancelPaymentPromise::class)->handle(
            $promise,
            $collector,
            'Cliente confirma que no podrá cumplir.',
        );

        $event = $cancelledPromise->events()->sole();

        $this->assertSame(PaymentPromiseStatus::Cancelled, $cancelledPromise->status);
        $this->assertSame(PaymentPromiseEventType::Cancelled, $event->type);
        $this->assertSame('Cliente confirma que no podrá cumplir.', $event->notes);
        $this->assertSame($collector->id, $event->user_id);
    }

    public function test_rejects_management_by_a_collector_who_does_not_own_the_promise(): void
    {
        [$promise] = $this->pendingPromise();
        $otherCollector = User::factory()->create();
        $otherCollector->companies()->attach($promise->company_id, ['is_default' => true]);
        $otherCollector->givePermissionTo('manage_payment_promises');

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('La promesa pertenece a otro gestor.');

        app(CancelPaymentPromise::class)->handle($promise, $otherCollector, 'Intento no autorizado.');
    }

    /** @return array{PaymentPromise, User} */
    private function pendingPromise(): array
    {
        Permission::findOrCreate('manage_payment_promises');
        Permission::findOrCreate('assign_cutoffs');
        $company = Company::factory()->create();
        $collector = User::factory()->create();
        $collector->companies()->attach($company, ['is_default' => true]);
        $collector->givePermissionTo('manage_payment_promises');
        $customer = Customer::factory()->for($company)->create();
        $cutoff = PortfolioCutoff::query()->create([
            'company_id' => $company->id,
            'customer_id' => $customer->id,
            'created_by' => $collector->id,
            'assigned_to' => $collector->id,
            'number' => 'COR-PROMISE-001',
            'cutoff_date' => '2026-11-10',
            'status' => PortfolioCutoffStatus::Assigned,
            'total_amount' => 100,
            'overdue_amount' => 100,
            'not_due_amount' => 0,
            'pending_amount' => 100,
        ]);
        $promise = PaymentPromise::query()->create([
            'company_id' => $company->id,
            'customer_id' => $customer->id,
            'portfolio_cutoff_id' => $cutoff->id,
            'collector_id' => $collector->id,
            'promised_for' => '2026-11-15',
            'promised_amount' => 60,
            'status' => PaymentPromiseStatus::Pending,
            'notes' => 'Promesa inicial.',
        ]);

        return [$promise, $collector];
    }
}
