<?php

namespace Tests\Feature\Actions\Portfolio;

use App\Actions\Portfolio\CreatePortfolioCutoffAction;
use App\Models\Company;
use App\Models\Customer;
use App\Models\ReceivableDocument;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use InvalidArgumentException;
use Tests\TestCase;

class CreatePortfolioCutoffActionTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_creates_an_immutable_snapshot_with_aging_totals(): void
    {
        $this->travelTo('2026-10-23 10:00:00');
        $company = Company::factory()->create();
        $creator = User::factory()->create();
        $creator->companies()->attach($company, ['is_default' => true]);
        $customer = Customer::factory()->for($company)->create();
        ReceivableDocument::factory()->for($company)->for($customer)->create([
            'current_balance' => 125.35,
            'original_amount' => 200,
            'issued_at' => '2026-08-01',
            'due_at' => '2026-09-01',
        ]);
        ReceivableDocument::factory()->for($company)->for($customer)->create([
            'current_balance' => 74.65,
            'original_amount' => 74.65,
            'issued_at' => '2026-10-01',
            'due_at' => '2026-10-30',
        ]);

        $cutoff = app(CreatePortfolioCutoffAction::class)->handle(
            $company,
            $customer,
            $creator,
            CarbonImmutable::parse('2026-10-23'),
        );

        $this->assertSame('200.00', $cutoff->total_amount);
        $this->assertSame('125.35', $cutoff->overdue_amount);
        $this->assertSame('74.65', $cutoff->not_due_amount);
        $this->assertSame('200.00', $cutoff->pending_amount);
        $this->assertSame('COR-0001', $cutoff->number);
        $this->assertSame(2, $cutoff->items->count());
        $this->assertSame(['31_60', 'not_due'], $cutoff->items->pluck('aging_bucket')->sort()->values()->all());

        $nextCutoff = app(CreatePortfolioCutoffAction::class)->handle(
            $company,
            $customer,
            $creator,
            CarbonImmutable::parse('2026-10-24'),
        );

        $this->assertSame('COR-0002', $nextCutoff->number);
        $this->assertSame(2, $company->fresh()->portfolio_cutoff_sequence);
    }

    public function test_rejects_a_cutoff_for_a_company_the_user_cannot_access(): void
    {
        $allowedCompany = Company::factory()->create();
        $otherCompany = Company::factory()->create();
        $creator = User::factory()->create();
        $creator->companies()->attach($allowedCompany, ['is_default' => true]);
        $customer = Customer::factory()->for($otherCompany)->create();
        ReceivableDocument::factory()->for($otherCompany)->for($customer)->create();

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('El usuario no tiene acceso a la empresa seleccionada.');

        app(CreatePortfolioCutoffAction::class)->handle(
            $otherCompany,
            $customer,
            $creator,
            CarbonImmutable::parse('2026-10-23'),
        );
    }
}
