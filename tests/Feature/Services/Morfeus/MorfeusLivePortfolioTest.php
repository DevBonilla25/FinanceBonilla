<?php

namespace Tests\Feature\Services\Morfeus;

use App\Models\Company;
use App\Services\Morfeus\MorfeusLivePortfolio;
use Carbon\CarbonImmutable;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class MorfeusLivePortfolioTest extends TestCase
{
    public function test_returns_only_valid_invoices_with_a_positive_balance(): void
    {
        $this->travelTo('2026-10-24 10:00:00');
        $company = $this->createMorfeusDatabase();
        $this->insertReferenceData();
        DB::connection('morfeus_test')->table('Ven_CabFactura')->insert([
            $this->invoice(['eIdDoc' => 1, 'aEstado' => 'V', 'dSaldo' => 95.40]),
            $this->invoice(['eIdDoc' => 2, 'aEstado' => 'A', 'dSaldo' => 200]),
            $this->invoice(['eIdDoc' => 3, 'aEstado' => 'V', 'dSaldo' => 0]),
        ]);

        $result = app(MorfeusLivePortfolio::class)->paginate($company, null, [], null, null, 1, 50);
        $records = array_values($result->items());

        $this->assertSame(1, $result->total());
        $this->assertSame(1, $records[0]['id']);
        $this->assertSame(95.4, $records[0]['current_balance']);
        $this->assertSame(206, $records[0]['days_overdue']);
    }

    public function test_combines_search_and_portfolio_filters(): void
    {
        $company = $this->createMorfeusDatabase();
        $this->insertReferenceData();
        DB::connection('morfeus_test')->table('Ven_CabFactura')->insert([
            $this->invoice(['eIdDoc' => 1, 'eCliente' => 35780, 'eVendedor' => 8, 'dSaldo' => 95.40]),
            $this->invoice(['eIdDoc' => 2, 'eCliente' => 40000, 'eVendedor' => 9, 'dSaldo' => 50]),
        ]);
        $filters = [
            'zone' => ['value' => 2],
            'date' => ['from' => '2026-03-01', 'until' => '2026-03-31'],
        ];

        $result = app(MorfeusLivePortfolio::class)->paginate($company, '002-016', $filters, 'current_balance', 'desc', 1, 25);
        $records = array_values($result->items());

        $this->assertSame(1, $result->total());
        $this->assertSame('ENRIQUEZ PASTUNA FRANKLIN GEOVANNY', $records[0]['customer_name']);
        $this->assertSame('ZONA GUAYAQUIL', $records[0]['zone_name']);
    }

    public function test_filters_by_overdue_day_range_and_calculates_filtered_balances(): void
    {
        $this->travelTo('2026-10-24 10:00:00');
        $company = $this->createMorfeusDatabase();
        $this->insertReferenceData();
        DB::connection('morfeus_test')->table('Ven_CabFactura')->insert([
            $this->invoice(['eIdDoc' => 1, 'dSaldo' => 1000, 'fFechaVencimiento' => '2026-09-24 08:00:00']),
            $this->invoice(['eIdDoc' => 2, 'dSaldo' => 2000, 'fFechaVencimiento' => '2026-08-26 08:00:00']),
            $this->invoice(['eIdDoc' => 3, 'dSaldo' => 3000, 'fFechaVencimiento' => '2026-09-25 08:00:00']),
            $this->invoice(['eIdDoc' => 4, 'dSaldo' => 4000, 'fFechaVencimiento' => '2026-08-25 08:00:00']),
        ]);
        $filters = ['overdue_days' => ['value' => 30]];

        $result = app(MorfeusLivePortfolio::class)->paginate($company, null, $filters, null, null, 1, 50);
        $summary = app(MorfeusLivePortfolio::class)->summary($company, null, $filters);

        $this->assertSame(2, $result->total());
        $this->assertSame([2, 1], array_keys($result->items()));
        $this->assertSame(3000.0, $summary['total_balance']);
        $this->assertSame(3000.0, $summary['overdue_balance']);
        $this->assertSame(0.0, $summary['not_due_balance']);
        $this->assertSame(2, $summary['documents']);
    }

    public function test_only_overdue_filter_excludes_documents_due_today_or_later(): void
    {
        $this->travelTo('2026-10-24 10:00:00');
        $company = $this->createMorfeusDatabase();
        $this->insertReferenceData();
        DB::connection('morfeus_test')->table('Ven_CabFactura')->insert([
            $this->invoice(['eIdDoc' => 1, 'dSaldo' => 2000, 'fFechaVencimiento' => '2026-10-23 08:00:00']),
            $this->invoice(['eIdDoc' => 2, 'dSaldo' => 1000, 'fFechaVencimiento' => '2026-10-24 08:00:00']),
            $this->invoice(['eIdDoc' => 3, 'dSaldo' => 3000, 'fFechaVencimiento' => '2026-11-15 08:00:00']),
        ]);
        $filters = ['only_overdue' => ['isActive' => true]];

        $result = app(MorfeusLivePortfolio::class)->paginate($company, null, $filters, null, null, 1, 50);
        $summary = app(MorfeusLivePortfolio::class)->summary($company, null, $filters);

        $this->assertSame(1, $result->total());
        $this->assertSame(1, array_values($result->items())[0]['id']);
        $this->assertSame(2000.0, $summary['total_balance']);
        $this->assertSame(2000.0, $summary['overdue_balance']);
        $this->assertSame(0.0, $summary['not_due_balance']);
        $this->assertSame(1, $summary['documents']);
    }

    public function test_returns_the_second_page_when_filtering_by_zone(): void
    {
        $company = $this->createMorfeusDatabase();
        $this->insertReferenceData();
        $invoices = [];

        for ($id = 1; $id <= 51; $id++) {
            $invoices[] = $this->invoice(['eIdDoc' => $id]);
        }

        DB::connection('morfeus_test')->table('Ven_CabFactura')->insert($invoices);
        $filters = ['zone' => ['value' => 2]];

        $result = app(MorfeusLivePortfolio::class)->paginate($company, null, $filters, null, null, 2, 50);
        $records = array_values($result->items());

        $this->assertSame(51, $result->total());
        $this->assertCount(1, $records);
        $this->assertSame(51, $records[0]['id']);
    }

    public function test_returns_matching_customers_and_snapshots_only_the_filtered_documents(): void
    {
        $this->travelTo('2026-10-24 10:00:00');
        $company = $this->createMorfeusDatabase();
        $this->insertReferenceData();
        DB::connection('morfeus_test')->table('Ven_CabFactura')->insert([
            $this->invoice(['eIdDoc' => 1, 'eCliente' => 35780, 'dSaldo' => 95.40, 'fFechaVencimiento' => '2026-09-10 08:00:00']),
            $this->invoice(['eIdDoc' => 2, 'eCliente' => 35780, 'dSaldo' => 50, 'fFechaVencimiento' => '2026-11-10 08:00:00']),
            $this->invoice(['eIdDoc' => 3, 'eCliente' => 40000, 'dSaldo' => 75, 'fFechaVencimiento' => '2026-09-10 08:00:00']),
        ]);
        $filters = ['only_overdue' => ['isActive' => true]];

        $customers = app(MorfeusLivePortfolio::class)->matchingCustomers($company, 'FRANKLIN', $filters);
        $snapshot = app(MorfeusLivePortfolio::class)->customerSnapshot(
            $company,
            35780,
            CarbonImmutable::parse('2026-10-24'),
            'FRANKLIN',
            $filters,
        );

        $this->assertSame([35780 => 'ENRIQUEZ PASTUNA FRANKLIN GEOVANNY · 0504330325001'], $customers);
        $this->assertSame([1], $snapshot->pluck('id')->all());
        $this->assertSame(95.4, $snapshot->first()['current_balance']);
    }

    private function createMorfeusDatabase(): Company
    {
        config([
            'database.connections.morfeus_test' => [
                'driver' => 'sqlite',
                'database' => ':memory:',
                'prefix' => '',
            ],
            'morfeus.open_receivable_statuses' => ['V'],
        ]);
        DB::purge('morfeus_test');

        Schema::connection('morfeus_test')->create('Ven_Cliente', function (Blueprint $table): void {
            $table->integer('eCodigo')->primary();
            $table->string('aCedRuc')->nullable();
            $table->string('aNombre')->nullable();
            $table->string('aRazonSocial')->nullable();
            $table->integer('eZona')->nullable();
        });
        Schema::connection('morfeus_test')->create('Gen_Zona', function (Blueprint $table): void {
            $table->integer('eCodigo')->primary();
            $table->string('aDescripcion');
        });
        Schema::connection('morfeus_test')->create('Gen_Empleado', function (Blueprint $table): void {
            $table->integer('eCodigo')->primary();
            $table->string('aApellido')->nullable();
            $table->string('aNombre')->nullable();
        });
        Schema::connection('morfeus_test')->create('Ven_CabFactura', function (Blueprint $table): void {
            $table->integer('eIdDoc')->primary();
            $table->integer('eCliente');
            $table->string('aSecuencia')->nullable();
            $table->integer('eNumeroFactura')->nullable();
            $table->dateTime('fFecha')->nullable();
            $table->dateTime('fFechaVencimiento')->nullable();
            $table->decimal('dTotal', 18, 2);
            $table->decimal('dSaldo', 18, 2);
            $table->integer('ePtoVta')->nullable();
            $table->integer('eVendedor')->nullable();
            $table->char('aEstado');
        });

        return Company::make(['morfeus_connection' => 'morfeus_test']);
    }

    private function insertReferenceData(): void
    {
        DB::connection('morfeus_test')->table('Gen_Zona')->insert([
            ['eCodigo' => 2, 'aDescripcion' => 'ZONA GUAYAQUIL'],
            ['eCodigo' => 3, 'aDescripcion' => 'ZONA QUITO'],
        ]);
        DB::connection('morfeus_test')->table('Gen_Empleado')->insert([
            ['eCodigo' => 8, 'aApellido' => 'PEREZ', 'aNombre' => 'JUAN'],
            ['eCodigo' => 9, 'aApellido' => 'LOPEZ', 'aNombre' => 'ANA'],
        ]);
        DB::connection('morfeus_test')->table('Ven_Cliente')->insert([
            ['eCodigo' => 35780, 'aCedRuc' => '0504330325001', 'aNombre' => 'ENRIQUEZ PASTUNA FRANKLIN GEOVANNY', 'aRazonSocial' => '', 'eZona' => 2],
            ['eCodigo' => 40000, 'aCedRuc' => '0999999999001', 'aNombre' => 'OTRO CLIENTE', 'aRazonSocial' => '', 'eZona' => 3],
        ]);
    }

    /** @param array<string, mixed> $overrides */
    private function invoice(array $overrides): array
    {
        return array_merge([
            'eIdDoc' => 1,
            'eCliente' => 35780,
            'aSecuencia' => '002-016-000018512',
            'eNumeroFactura' => 18512,
            'fFecha' => '2026-03-24 08:00:00',
            'fFechaVencimiento' => '2026-04-01 08:00:00',
            'dTotal' => 95.40,
            'dSaldo' => 95.40,
            'ePtoVta' => 16,
            'eVendedor' => 8,
            'aEstado' => 'V',
        ], $overrides);
    }
}
