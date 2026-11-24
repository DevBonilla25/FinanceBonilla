<?php

namespace Tests\Feature;

use App\Actions\Collection\RegisterCollectionAction;
use App\Enums\CollectionActionChannel;
use App\Enums\CollectionActionResult;
use App\Enums\CollectionPaymentMethod;
use App\Enums\DocumentType;
use App\Enums\PortfolioCutoffStatus;
use App\Models\Company;
use App\Models\Customer;
use App\Models\PaymentPromise;
use App\Models\PortfolioCutoff;
use App\Models\PortfolioCutoffItem;
use App\Models\ReceivableDocument;
use App\Models\ReportedCollection;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class RegisterCollectionActionTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_registers_the_management_and_updates_reported_totals(): void
    {
        [$company, $collector, $cutoff, $item] = $this->cutoffWithItem();

        $action = app(RegisterCollectionAction::class)->handle(
            cutoff: $cutoff,
            item: $item,
            collector: $collector,
            channel: CollectionActionChannel::WhatsApp,
            result: CollectionActionResult::PartialPayment,
            managedAt: CarbonImmutable::parse('2026-10-28 09:00'),
            notes: 'Cliente reporta transferencia parcial.',
            reportedAmount: 40,
            paymentDetails: [
                'payment_method' => CollectionPaymentMethod::Cash,
                'allocations' => [['portfolio_cutoff_item_id' => $item->id, 'reported_amount' => 40]],
            ],
        );

        $this->assertSame($company->id, $action->company_id);
        $this->assertSame('40.00', $action->reported_amount);
        $this->assertSame('payment_reported', $item->fresh()->management_status);
        $this->assertSame('40.00', $item->fresh()->reported_collected_amount);
        $this->assertSame(PortfolioCutoffStatus::InProgress, $cutoff->fresh()->status);
        $this->assertSame('100.00', $cutoff->fresh()->pending_amount, 'Un cobro reportado no reduce el saldo hasta ser conciliado.');
        $this->assertSame($action->id, ReportedCollection::query()->sole()->collection_action_id);
    }

    public function test_registers_repeated_management_for_the_whole_cutoff(): void
    {
        [, $collector, $cutoff, $item] = $this->cutoffWithItem();

        $firstAction = app(RegisterCollectionAction::class)->handle(
            cutoff: $cutoff,
            item: null,
            collector: $collector,
            channel: CollectionActionChannel::Call,
            result: CollectionActionResult::Contacted,
            managedAt: CarbonImmutable::parse('2026-11-04 09:00'),
            notes: 'Primer contacto.',
        );
        $secondAction = app(RegisterCollectionAction::class)->handle(
            cutoff: $cutoff->fresh(),
            item: null,
            collector: $collector,
            channel: CollectionActionChannel::WhatsApp,
            result: CollectionActionResult::PartialPayment,
            managedAt: CarbonImmutable::parse('2026-11-04 11:00'),
            notes: 'Segundo contacto con promesa.',
            reportedAmount: 25,
            paymentDetails: [
                'payment_method' => CollectionPaymentMethod::Cash,
                'allocations' => [['portfolio_cutoff_item_id' => $item->id, 'reported_amount' => 25]],
            ],
        );

        $this->assertNull($firstAction->portfolio_cutoff_item_id);
        $this->assertNull($secondAction->portfolio_cutoff_item_id);
        $this->assertSame(2, $cutoff->actions()->count());
        $this->assertSame(PortfolioCutoffStatus::Managed, $cutoff->fresh()->status);
        $this->assertSame(25.0, (float) $cutoff->actions()->sum('reported_amount'));
    }

    public function test_partial_payments_are_isolated_between_different_cutoffs(): void
    {
        [, $firstCollector, $firstCutoff, $firstItem] = $this->cutoffWithItem();
        [, $secondCollector, $secondCutoff, $secondItem] = $this->cutoffWithItem();
        $firstCutoff->update(['total_amount' => 1000, 'overdue_amount' => 1000, 'pending_amount' => 1000]);
        $firstItem->update(['balance_at_cutoff' => 1000, 'pending_amount' => 1000]);
        $secondCutoff->update(['total_amount' => 1000, 'overdue_amount' => 1000, 'pending_amount' => 1000]);
        $secondItem->update(['balance_at_cutoff' => 1000, 'pending_amount' => 1000]);

        $firstAction = app(RegisterCollectionAction::class)->handle(
            cutoff: $firstCutoff->fresh(),
            item: null,
            collector: $firstCollector,
            channel: CollectionActionChannel::WhatsApp,
            result: CollectionActionResult::PartialPayment,
            managedAt: CarbonImmutable::parse('2026-11-20 20:50'),
            notes: 'Primer abono.',
            reportedAmount: 500,
            paymentDetails: [
                'payment_method' => CollectionPaymentMethod::Cash,
                'application_mode' => 'automatic',
            ],
        );
        $secondAction = app(RegisterCollectionAction::class)->handle(
            cutoff: $secondCutoff->fresh(),
            item: null,
            collector: $secondCollector,
            channel: CollectionActionChannel::WhatsApp,
            result: CollectionActionResult::PartialPayment,
            managedAt: CarbonImmutable::parse('2026-11-20 21:04'),
            notes: 'Segundo abono.',
            reportedAmount: 500,
            paymentDetails: [
                'payment_method' => CollectionPaymentMethod::Cash,
                'application_mode' => 'automatic',
            ],
        );
        $firstCollection = ReportedCollection::query()
            ->where('collection_action_id', $firstAction->id)
            ->sole();
        $secondCollection = ReportedCollection::query()
            ->where('collection_action_id', $secondAction->id)
            ->sole();

        $this->assertSame('500.00', $firstAction->reported_amount);
        $this->assertSame('500.00', $secondAction->reported_amount);
        $this->assertSame('500.00', $firstCollection->reported_amount);
        $this->assertSame('500.00', $secondCollection->reported_amount);
        $this->assertSame($firstCutoff->id, $firstCollection->portfolio_cutoff_id);
        $this->assertSame($secondCutoff->id, $secondCollection->portfolio_cutoff_id);
        $this->assertSame($firstItem->id, $firstCollection->allocations()->sole()->portfolio_cutoff_item_id);
        $this->assertSame($secondItem->id, $secondCollection->allocations()->sole()->portfolio_cutoff_item_id);
    }

    public function test_rejects_a_reported_amount_greater_than_the_cutoff_balance(): void
    {
        [, $collector, $cutoff, $item] = $this->cutoffWithItem();

        $this->expectExceptionMessage('El valor reportado debe ser mayor que cero y no superar el saldo pendiente.');

        app(RegisterCollectionAction::class)->handle(
            cutoff: $cutoff,
            item: $item,
            collector: $collector,
            channel: CollectionActionChannel::Call,
            result: CollectionActionResult::PaymentReported,
            managedAt: CarbonImmutable::parse('2026-10-28 09:00'),
            notes: 'Valor inválido.',
            reportedAmount: 101,
        );
    }

    public function test_creates_a_payment_promise_linked_to_the_management(): void
    {
        $this->travelTo('2026-11-10 08:00:00');
        [$company, $collector, $cutoff, $item] = $this->cutoffWithItem();

        $action = app(RegisterCollectionAction::class)->handle(
            cutoff: $cutoff,
            item: $item,
            collector: $collector,
            channel: CollectionActionChannel::Call,
            result: CollectionActionResult::PaymentPromised,
            managedAt: CarbonImmutable::parse('2026-11-10 09:00'),
            notes: 'Cliente pagará por transferencia.',
            promisedFor: CarbonImmutable::parse('2026-11-14'),
            promisedAmount: 75,
            expectedPaymentMethod: 'Transferencia',
        );

        $promise = PaymentPromise::query()->sole();

        $this->assertSame($action->id, $promise->collection_action_id);
        $this->assertSame($company->id, $promise->company_id);
        $this->assertSame($collector->id, $promise->collector_id);
        $this->assertSame('75.00', $promise->promised_amount);
        $this->assertSame('2026-11-14', $promise->promised_for->toDateString());
        $this->assertSame('promised', $item->fresh()->management_status);
    }

    public function test_a_new_management_completes_previous_pending_follow_up(): void
    {
        [, $collector, $cutoff] = $this->cutoffWithItem();
        $previousAction = app(RegisterCollectionAction::class)->handle(
            cutoff: $cutoff,
            item: null,
            collector: $collector,
            channel: CollectionActionChannel::Call,
            result: CollectionActionResult::Rescheduled,
            managedAt: CarbonImmutable::parse('2026-11-10 09:00'),
            notes: 'Solicita llamada posterior.',
            nextActionAt: CarbonImmutable::parse('2026-11-11 10:00'),
        );

        $newAction = app(RegisterCollectionAction::class)->handle(
            cutoff: $cutoff->fresh(),
            item: null,
            collector: $collector,
            channel: CollectionActionChannel::WhatsApp,
            result: CollectionActionResult::Contacted,
            managedAt: CarbonImmutable::parse('2026-11-11 10:05'),
            notes: 'Seguimiento atendido.',
        );

        $this->assertSame('2026-11-11 10:05:00', $previousAction->fresh()->followed_up_at->format('Y-m-d H:i:s'));
        $this->assertSame($newAction->id, $previousAction->fresh()->followed_up_by_action_id);
    }

    /** @return array{Company, User, PortfolioCutoff, PortfolioCutoffItem} */
    private function cutoffWithItem(): array
    {
        $company = Company::factory()->create();
        $collector = User::factory()->create();
        $collector->companies()->attach($company, ['is_default' => true]);
        Permission::findOrCreate('manage_collection_actions');
        Permission::findOrCreate('report_collections');
        $collector->givePermissionTo('manage_collection_actions');
        $collector->givePermissionTo('report_collections');
        $customer = Customer::factory()->for($company)->create();
        $document = ReceivableDocument::factory()->for($company)->for($customer)->create([
            'source_type' => DocumentType::Invoice,
            'current_balance' => 100,
            'original_amount' => 150,
        ]);
        $cutoff = PortfolioCutoff::query()->create([
            'company_id' => $company->id,
            'customer_id' => $customer->id,
            'created_by' => $collector->id,
            'assigned_to' => $collector->id,
            'number' => 'COR-TEST-001',
            'cutoff_date' => '2026-10-28',
            'status' => PortfolioCutoffStatus::Assigned,
            'total_amount' => 100,
            'overdue_amount' => 100,
            'not_due_amount' => 0,
            'pending_amount' => 100,
        ]);
        $item = PortfolioCutoffItem::query()->create([
            'portfolio_cutoff_id' => $cutoff->id,
            'receivable_document_id' => $document->id,
            'document_number' => $document->document_number,
            'issued_at' => '2026-08-01',
            'due_at' => '2026-09-01',
            'original_amount' => 150,
            'balance_at_cutoff' => 100,
            'days_overdue' => 57,
            'aging_bucket' => '31_60',
            'pending_amount' => 100,
        ]);

        return [$company, $collector, $cutoff, $item];
    }
}
