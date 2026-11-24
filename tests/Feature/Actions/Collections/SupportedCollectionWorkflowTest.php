<?php

namespace Tests\Feature\Actions\Collections;

use App\Actions\Collections\RegisterSupportedCollection;
use App\Actions\Collections\ReplaceSupportedCollection;
use App\Actions\Collections\TransitionSupportedCollection;
use App\Enums\CollectionActionChannel;
use App\Enums\CollectionActionResult;
use App\Enums\CollectionPaymentMethod;
use App\Enums\CollectionVerificationStatus;
use App\Enums\DocumentType;
use App\Enums\PaymentPromiseStatus;
use App\Enums\PortfolioCutoffStatus;
use App\Models\CollectionAction;
use App\Models\Company;
use App\Models\Customer;
use App\Models\PaymentPromise;
use App\Models\PortfolioCutoff;
use App\Models\PortfolioCutoffItem;
use App\Models\ReceivableDocument;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class SupportedCollectionWorkflowTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_allocates_a_full_cutoff_without_entering_each_invoice_amount(): void
    {
        [$collector, , $cutoff, $firstItem] = $this->workflowData();
        $secondItem = $this->addCutoffItem($cutoff, 50, '2026-10-15');

        $collection = app(RegisterSupportedCollection::class)->handle(
            cutoff: $cutoff,
            collector: $collector,
            reportedAt: CarbonImmutable::parse('2026-11-10 09:00'),
            reportedAmount: 150,
            paymentMethod: CollectionPaymentMethod::Cash,
            applicationMode: 'full_cutoff',
        );

        $this->assertSame([
            $firstItem->id => '100.00',
            $secondItem->id => '50.00',
        ], $collection->allocations()->orderBy('portfolio_cutoff_item_id')->pluck('reported_amount', 'portfolio_cutoff_item_id')->all());
    }

    public function test_distributes_an_amount_automatically_from_the_oldest_invoice(): void
    {
        [$collector, , $cutoff, $firstItem] = $this->workflowData();
        $secondItem = $this->addCutoffItem($cutoff, 50, '2026-10-15');

        $collection = app(RegisterSupportedCollection::class)->handle(
            cutoff: $cutoff,
            collector: $collector,
            reportedAt: CarbonImmutable::parse('2026-11-10 09:00'),
            reportedAmount: 120,
            paymentMethod: CollectionPaymentMethod::Cash,
            applicationMode: 'automatic',
        );

        $this->assertSame([
            $firstItem->id => '100.00',
            $secondItem->id => '20.00',
        ], $collection->allocations()->orderBy('portfolio_cutoff_item_id')->pluck('reported_amount', 'portfolio_cutoff_item_id')->all());
    }

    public function test_distributes_an_amount_only_between_selected_invoices(): void
    {
        [$collector, , $cutoff] = $this->workflowData();
        $selectedItem = $this->addCutoffItem($cutoff, 50, '2026-10-15');

        $collection = app(RegisterSupportedCollection::class)->handle(
            cutoff: $cutoff,
            collector: $collector,
            reportedAt: CarbonImmutable::parse('2026-11-10 09:00'),
            reportedAmount: 30,
            paymentMethod: CollectionPaymentMethod::Cash,
            applicationMode: 'selected',
            selectedItemIds: [$selectedItem->id],
        );

        $this->assertSame([
            $selectedItem->id => '30.00',
        ], $collection->allocations()->pluck('reported_amount', 'portfolio_cutoff_item_id')->all());
    }

    public function test_registers_a_check_as_supported_without_counting_it_as_confirmed(): void
    {
        [$collector, $supervisor, $cutoff, $item] = $this->workflowData();

        $collection = app(RegisterSupportedCollection::class)->handle(
            cutoff: $cutoff,
            collector: $collector,
            reportedAt: CarbonImmutable::parse('2026-11-10 09:00'),
            reportedAmount: 100,
            paymentMethod: CollectionPaymentMethod::Check,
            allocations: [['portfolio_cutoff_item_id' => $item->id, 'reported_amount' => 100]],
            reference: 'CHEQUE-001',
            bankName: 'Banco de prueba',
            checkNumber: '000123',
            checkDueDate: CarbonImmutable::parse('2026-11-15'),
            evidencePath: 'collection-evidence/cheque.pdf',
        );

        $this->assertSame(CollectionVerificationStatus::CheckReceived, $collection->verification_status);
        $this->assertSame('0.00', $collection->confirmed_amount);
        $this->assertSame('0.00', $item->fresh()->confirmed_collected_amount);
        $this->assertSame('100.00', $cutoff->fresh()->pending_amount);
        $this->assertSame(1, $collection->events()->count());

        $deposited = app(TransitionSupportedCollection::class)->handle(
            collection: $collection,
            actor: $supervisor,
            targetStatus: CollectionVerificationStatus::CheckDeposited,
            notes: 'Cheque depositado.',
            depositReference: 'DEP-001',
            depositEvidencePath: 'collection-deposit-evidence/deposito.pdf',
        );

        $this->assertSame(CollectionVerificationStatus::CheckDeposited, $deposited->verification_status);
        $this->assertSame('DEP-001', $deposited->deposit_reference);
        $this->assertSame('collection-deposit-evidence/deposito.pdf', $deposited->deposit_evidence_path);
    }

    public function test_confirmation_updates_invoice_cutoff_and_payment_promise(): void
    {
        $this->travelTo('2026-11-16 10:00:00');
        [$collector, $supervisor, $cutoff, $item] = $this->workflowData();
        $promise = PaymentPromise::query()->create([
            'company_id' => $cutoff->company_id,
            'customer_id' => $cutoff->customer_id,
            'portfolio_cutoff_id' => $cutoff->id,
            'collector_id' => $collector->id,
            'promised_for' => '2026-11-15',
            'promised_amount' => 100,
            'status' => PaymentPromiseStatus::Pending,
        ]);
        $collection = app(RegisterSupportedCollection::class)->handle(
            cutoff: $cutoff,
            collector: $collector,
            reportedAt: CarbonImmutable::parse('2026-11-10 09:00'),
            reportedAmount: 100,
            paymentMethod: CollectionPaymentMethod::Transfer,
            allocations: [['portfolio_cutoff_item_id' => $item->id, 'reported_amount' => 100]],
            reference: 'TRX-001',
            bankName: 'Banco de prueba',
            evidencePath: 'collection-evidence/transferencia.pdf',
        );

        $confirmed = app(TransitionSupportedCollection::class)->handle(
            collection: $collection,
            actor: $supervisor,
            targetStatus: CollectionVerificationStatus::Confirmed,
            notes: 'Transferencia verificada.',
            confirmedAmount: 100,
        );

        $this->assertSame(CollectionVerificationStatus::Confirmed, $confirmed->verification_status);
        $this->assertSame('100.00', $confirmed->confirmed_amount);
        $this->assertSame('100.00', $item->fresh()->confirmed_collected_amount);
        $this->assertSame('0.00', $item->fresh()->pending_amount);
        $this->assertSame('100.00', $cutoff->fresh()->confirmed_collected_amount);
        $this->assertSame('0.00', $cutoff->fresh()->pending_amount);
        $this->assertSame(PaymentPromiseStatus::Fulfilled, $promise->fresh()->status);
        $this->assertSame('TRX-001', $confirmed->reference);
    }

    public function test_supervisor_replaces_an_unconfirmed_collection_and_updates_the_operational_total(): void
    {
        $this->travelTo('2026-11-21 14:00:00');
        [$collector, $supervisor, $cutoff, $item] = $this->workflowData();
        $cutoff->update(['total_amount' => 1000, 'overdue_amount' => 1000, 'pending_amount' => 1000]);
        $item->update(['original_amount' => 1000, 'balance_at_cutoff' => 1000, 'pending_amount' => 1000]);
        $management = CollectionAction::query()->create([
            'company_id' => $cutoff->company_id,
            'customer_id' => $cutoff->customer_id,
            'portfolio_cutoff_id' => $cutoff->id,
            'collector_id' => $collector->id,
            'channel' => CollectionActionChannel::WhatsApp,
            'result' => CollectionActionResult::PartialPayment,
            'notes' => 'Abono reportado.',
            'managed_at' => '2026-11-20 20:50:00',
            'reported_amount' => 496,
        ]);
        $original = app(RegisterSupportedCollection::class)->handle(
            cutoff: $cutoff,
            collector: $collector,
            reportedAt: CarbonImmutable::parse('2026-11-20 20:50'),
            reportedAmount: 496,
            paymentMethod: CollectionPaymentMethod::Cash,
            applicationMode: 'automatic',
            collectionAction: $management,
        );

        $replacement = app(ReplaceSupportedCollection::class)->handle(
            collection: $original,
            supervisor: $supervisor,
            correctedAmount: 500,
            reason: 'Corrección autorizada por error de digitación.',
        );

        $this->assertSame(CollectionVerificationStatus::Replaced, $original->fresh()->verification_status);
        $this->assertSame('496.00', $original->reported_amount);
        $this->assertSame('500.00', $replacement->reported_amount);
        $this->assertSame($original->id, $replacement->replacement_of_id);
        $this->assertSame($collector->id, $replacement->collector_id);
        $this->assertSame(500.0, (float) $cutoff->reportedCollections()->active()->sum('reported_amount'));
        $this->assertSame('500.00', $item->fresh()->reported_collected_amount);
        $this->assertSame('500.00', $management->fresh()->reported_amount);
        $this->assertSame($supervisor->id, $original->events()->latest('id')->firstOrFail()->user_id);
    }

    public function test_collector_cannot_replace_a_supported_collection_without_reconciliation_permission(): void
    {
        [$collector, , $cutoff] = $this->workflowData();
        $original = app(RegisterSupportedCollection::class)->handle(
            cutoff: $cutoff,
            collector: $collector,
            reportedAt: CarbonImmutable::parse('2026-11-20 20:50'),
            reportedAmount: 50,
            paymentMethod: CollectionPaymentMethod::Cash,
            applicationMode: 'automatic',
        );

        $this->expectExceptionMessage('El usuario no tiene permiso para corregir cobros.');

        app(ReplaceSupportedCollection::class)->handle(
            collection: $original,
            supervisor: $collector,
            correctedAmount: 60,
            reason: 'Intento de corrección sin autorización.',
        );
    }

    /** @return array{User, User, PortfolioCutoff, PortfolioCutoffItem} */
    private function workflowData(): array
    {
        Permission::findOrCreate('report_collections');
        Permission::findOrCreate('reconcile_collections');
        $company = Company::factory()->create();
        $collector = User::factory()->create();
        $collector->companies()->attach($company, ['is_default' => true]);
        $collector->givePermissionTo('report_collections');
        $supervisor = User::factory()->create();
        $supervisor->companies()->attach($company, ['is_default' => true]);
        $supervisor->givePermissionTo('reconcile_collections');
        $customer = Customer::factory()->for($company)->create();
        $document = ReceivableDocument::factory()->for($company)->for($customer)->create([
            'source_type' => DocumentType::Invoice,
            'current_balance' => 100,
            'original_amount' => 100,
        ]);
        $cutoff = PortfolioCutoff::query()->create([
            'company_id' => $company->id,
            'customer_id' => $customer->id,
            'created_by' => $collector->id,
            'assigned_to' => $collector->id,
            'number' => 'COR-COBRO-001',
            'cutoff_date' => '2026-11-10',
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
            'issued_at' => '2026-09-01',
            'due_at' => '2026-10-01',
            'original_amount' => 100,
            'balance_at_cutoff' => 100,
            'days_overdue' => 40,
            'aging_bucket' => '31_60',
            'pending_amount' => 100,
        ]);

        return [$collector, $supervisor, $cutoff, $item];
    }

    private function addCutoffItem(PortfolioCutoff $cutoff, float $balance, string $dueAt): PortfolioCutoffItem
    {
        $document = ReceivableDocument::factory()
            ->for($cutoff->company)
            ->for($cutoff->customer)
            ->create([
                'source_type' => DocumentType::Invoice,
                'current_balance' => $balance,
                'original_amount' => $balance,
                'due_at' => $dueAt,
            ]);

        return PortfolioCutoffItem::query()->create([
            'portfolio_cutoff_id' => $cutoff->id,
            'receivable_document_id' => $document->id,
            'document_number' => $document->document_number,
            'issued_at' => '2026-09-15',
            'due_at' => $dueAt,
            'original_amount' => $balance,
            'balance_at_cutoff' => $balance,
            'days_overdue' => 26,
            'aging_bucket' => '1_30',
            'pending_amount' => $balance,
        ]);
    }
}
