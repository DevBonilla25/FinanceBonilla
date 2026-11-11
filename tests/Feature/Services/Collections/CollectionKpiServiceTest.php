<?php

namespace Tests\Feature\Services\Collections;

use App\Enums\CollectionVerificationStatus;
use App\Models\Company;
use App\Models\ReportedCollection;
use App\Models\User;
use App\Services\Collections\CollectionKpiService;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class CollectionKpiServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_calculates_confirmed_supported_pending_and_rejected_values_for_each_period(): void
    {
        $company = Company::factory()->create();
        $supervisor = User::factory()->create();
        $collector = User::factory()->create();
        $supervisor->companies()->attach($company);
        Permission::findOrCreate('assign_cutoffs');
        $supervisor->givePermissionTo('assign_cutoffs');

        ReportedCollection::factory()->for($company)->for($collector, 'collector')->create([
            'reported_at' => '2026-11-11 09:00:00',
            'verified_at' => '2026-11-11 10:00:00',
            'reported_amount' => 100,
            'confirmed_amount' => 100,
            'verification_status' => CollectionVerificationStatus::Confirmed,
        ]);
        ReportedCollection::factory()->for($company)->for($collector, 'collector')->create([
            'reported_at' => '2026-11-10 09:00:00',
            'reported_amount' => 80,
            'confirmed_amount' => 0,
            'verification_status' => CollectionVerificationStatus::Pending,
        ]);
        ReportedCollection::factory()->for($company)->for($collector, 'collector')->create([
            'reported_at' => '2026-11-09 09:00:00',
            'reported_amount' => 30,
            'confirmed_amount' => 0,
            'verification_status' => CollectionVerificationStatus::Rejected,
        ]);
        ReportedCollection::factory()->for($company)->for($collector, 'collector')->create([
            'reported_at' => '2026-10-30 09:00:00',
            'verified_at' => '2026-11-05 10:00:00',
            'reported_amount' => 50,
            'confirmed_amount' => 50,
            'verification_status' => CollectionVerificationStatus::Confirmed,
        ]);

        $summary = (new CollectionKpiService)->summary(
            $supervisor,
            CarbonImmutable::parse('2026-11-11'),
            'month',
            $company->id,
        );

        $this->assertSame(100.0, $summary['confirmed_today']);
        $this->assertSame(100.0, $summary['confirmed_week']);
        $this->assertSame(150.0, $summary['confirmed_month']);
        $this->assertSame(210.0, $summary['supported']);
        $this->assertSame(3, $summary['supported_count']);
        $this->assertSame(80.0, $summary['pending']);
        $this->assertSame(1, $summary['pending_count']);
        $this->assertSame(30.0, $summary['rejected']);
        $this->assertSame(1, $summary['rejected_count']);
    }

    public function test_it_never_exposes_collections_from_an_unassigned_company(): void
    {
        $accessibleCompany = Company::factory()->create();
        $otherCompany = Company::factory()->create();
        $viewer = User::factory()->create();
        $viewer->companies()->attach($accessibleCompany);

        ReportedCollection::factory()->for($accessibleCompany)->for($viewer, 'collector')->create([
            'verified_at' => '2026-11-11 10:00:00',
            'confirmed_amount' => 25,
            'verification_status' => CollectionVerificationStatus::Confirmed,
        ]);
        ReportedCollection::factory()->for($otherCompany)->for($viewer, 'collector')->create([
            'verified_at' => '2026-11-11 10:00:00',
            'confirmed_amount' => 900,
            'verification_status' => CollectionVerificationStatus::Confirmed,
        ]);

        $summary = (new CollectionKpiService)->summary(
            $viewer,
            CarbonImmutable::parse('2026-11-11'),
        );

        $this->assertSame(25.0, $summary['confirmed_today']);
    }

    public function test_it_restricts_a_collector_to_their_own_results(): void
    {
        $company = Company::factory()->create();
        $collector = User::factory()->create();
        $otherCollector = User::factory()->create();
        $collector->companies()->attach($company);

        ReportedCollection::factory()->for($company)->for($collector, 'collector')->create([
            'verified_at' => '2026-11-11 10:00:00',
            'confirmed_amount' => 40,
            'verification_status' => CollectionVerificationStatus::Confirmed,
        ]);
        ReportedCollection::factory()->for($company)->for($otherCollector, 'collector')->create([
            'verified_at' => '2026-11-11 10:00:00',
            'confirmed_amount' => 500,
            'verification_status' => CollectionVerificationStatus::Confirmed,
        ]);

        $summary = (new CollectionKpiService)->summary(
            $collector,
            CarbonImmutable::parse('2026-11-11'),
            collectorId: $otherCollector->id,
        );

        $this->assertSame(40.0, $summary['confirmed_today']);

        $performance = (new CollectionKpiService)->collectorPerformanceQuery(
            $collector,
            CarbonImmutable::parse('2026-11-11'),
            collectorId: $otherCollector->id,
        )->get();

        $this->assertCount(1, $performance);
        $this->assertSame($collector->id, $performance->sole()->id);
    }
}
