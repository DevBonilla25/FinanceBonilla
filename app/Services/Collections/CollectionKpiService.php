<?php

namespace App\Services\Collections;

use App\Enums\CollectionVerificationStatus;
use App\Models\Company;
use App\Models\ReportedCollection;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;

class CollectionKpiService
{
    /** @return array{confirmed_today: float, confirmed_week: float, confirmed_month: float, supported: float, supported_count: int, pending: float, pending_count: int, rejected: float, rejected_count: int, period_start: CarbonImmutable, period_end: CarbonImmutable} */
    public function summary(
        User $viewer,
        CarbonImmutable $referenceDate,
        string $period = 'month',
        ?int $companyId = null,
        ?int $collectorId = null,
    ): array {
        [$periodStart, $periodEnd] = $this->periodRange($referenceDate, $period);
        $baseQuery = $this->accessibleCollectionsQuery($viewer, $companyId, $collectorId);
        $confirmedStatuses = $this->confirmedStatuses();
        $pendingStatuses = $this->pendingStatuses();

        $confirmed = fn (CarbonImmutable $start, CarbonImmutable $end): float => (float) (clone $baseQuery)
            ->whereIn('verification_status', $confirmedStatuses)
            ->whereBetween('verified_at', [$start, $end])
            ->sum('confirmed_amount');

        $supportedQuery = (clone $baseQuery)
            ->whereBetween('reported_at', [$periodStart, $periodEnd])
            ->whereNotIn('verification_status', [
                CollectionVerificationStatus::Cancelled,
                CollectionVerificationStatus::Replaced,
            ]);
        $pendingQuery = (clone $baseQuery)
            ->whereBetween('reported_at', [$periodStart, $periodEnd])
            ->whereIn('verification_status', $pendingStatuses);
        $rejectedQuery = (clone $baseQuery)
            ->whereBetween('reported_at', [$periodStart, $periodEnd])
            ->where('verification_status', CollectionVerificationStatus::Rejected);

        return [
            'confirmed_today' => $confirmed($referenceDate->startOfDay(), $referenceDate->endOfDay()),
            'confirmed_week' => $confirmed($referenceDate->startOfWeek(), $referenceDate->endOfWeek()),
            'confirmed_month' => $confirmed($referenceDate->startOfMonth(), $referenceDate->endOfMonth()),
            'supported' => (float) (clone $supportedQuery)->sum('reported_amount'),
            'supported_count' => (clone $supportedQuery)->count(),
            'pending' => (float) (clone $pendingQuery)->sum('reported_amount'),
            'pending_count' => (clone $pendingQuery)->count(),
            'rejected' => (float) (clone $rejectedQuery)->sum('reported_amount'),
            'rejected_count' => (clone $rejectedQuery)->count(),
            'period_start' => $periodStart,
            'period_end' => $periodEnd,
        ];
    }

    /** @return Builder<User> */
    public function collectorPerformanceQuery(
        User $viewer,
        CarbonImmutable $referenceDate,
        string $period = 'month',
        ?int $companyId = null,
        ?int $collectorId = null,
    ): Builder {
        [$start, $end] = $this->periodRange($referenceDate, $period);
        $accessibleCompanyIds = $this->accessibleCompanyIds($viewer);
        $effectiveCollectorId = $viewer->can('assign_cutoffs') || $viewer->can('manage_companies')
            ? $collectorId
            : $viewer->id;
        $confirmedStatuses = $this->confirmedStatuses();
        $pendingStatuses = $this->pendingStatuses();

        $scope = function (Builder $query) use ($accessibleCompanyIds, $companyId, $effectiveCollectorId): Builder {
            return $query
                ->whereIn('company_id', $accessibleCompanyIds)
                ->when($companyId, fn (Builder $query): Builder => $query->where('company_id', $companyId))
                ->when($effectiveCollectorId, fn (Builder $query): Builder => $query->where('collector_id', $effectiveCollectorId));
        };
        $reportedInPeriod = fn (Builder $query): Builder => $scope($query)
            ->whereBetween('reported_at', [$start, $end]);
        $verifiedInPeriod = fn (Builder $query): Builder => $scope($query)
            ->whereBetween('verified_at', [$start, $end]);

        return User::query()
            ->select('users.*')
            ->whereHas('reportedCollections', function (Builder $query) use ($reportedInPeriod, $verifiedInPeriod): void {
                $query->where(fn (Builder $query): Builder => $query
                    ->where(fn (Builder $query): Builder => $reportedInPeriod($query))
                    ->orWhere(fn (Builder $query): Builder => $verifiedInPeriod($query)));
            })
            ->withCount([
                'reportedCollections as supported_collections_count' => fn (Builder $query): Builder => $reportedInPeriod($query)
                    ->whereNotIn('verification_status', [CollectionVerificationStatus::Cancelled, CollectionVerificationStatus::Replaced]),
            ])
            ->withSum([
                'reportedCollections as supported_amount' => fn (Builder $query): Builder => $reportedInPeriod($query)
                    ->whereNotIn('verification_status', [CollectionVerificationStatus::Cancelled, CollectionVerificationStatus::Replaced]),
            ], 'reported_amount')
            ->withSum([
                'reportedCollections as confirmed_amount' => fn (Builder $query): Builder => $verifiedInPeriod($query)
                    ->whereIn('verification_status', $confirmedStatuses),
            ], 'confirmed_amount')
            ->withSum([
                'reportedCollections as converted_amount' => fn (Builder $query): Builder => $reportedInPeriod($query)
                    ->whereIn('verification_status', $confirmedStatuses),
            ], 'confirmed_amount')
            ->withSum([
                'reportedCollections as pending_amount' => fn (Builder $query): Builder => $reportedInPeriod($query)
                    ->whereIn('verification_status', $pendingStatuses),
            ], 'reported_amount')
            ->withSum([
                'reportedCollections as rejected_amount' => fn (Builder $query): Builder => $reportedInPeriod($query)
                    ->where('verification_status', CollectionVerificationStatus::Rejected),
            ], 'reported_amount')
            ->orderByDesc('confirmed_amount')
            ->orderBy('name');
    }

    /** @return array{CarbonImmutable, CarbonImmutable} */
    public function periodRange(CarbonImmutable $referenceDate, string $period): array
    {
        return match ($period) {
            'day' => [$referenceDate->startOfDay(), $referenceDate->endOfDay()],
            'week' => [$referenceDate->startOfWeek(), $referenceDate->endOfWeek()],
            default => [$referenceDate->startOfMonth(), $referenceDate->endOfMonth()],
        };
    }

    /** @return Builder<ReportedCollection> */
    private function accessibleCollectionsQuery(User $viewer, ?int $companyId, ?int $collectorId): Builder
    {
        $query = ReportedCollection::query()
            ->whereIn('company_id', $this->accessibleCompanyIds($viewer))
            ->when($companyId, fn (Builder $query): Builder => $query->where('company_id', $companyId));

        if (! $viewer->can('assign_cutoffs') && ! $viewer->can('manage_companies')) {
            return $query->where('collector_id', $viewer->id);
        }

        return $query->when($collectorId, fn (Builder $query): Builder => $query->where('collector_id', $collectorId));
    }

    /** @return array<int, int> */
    private function accessibleCompanyIds(User $viewer): array
    {
        return $viewer->can('manage_companies')
            ? Company::query()->pluck('id')->all()
            : $viewer->companies()->pluck('companies.id')->all();
    }

    /** @return array<int, CollectionVerificationStatus> */
    private function confirmedStatuses(): array
    {
        return [CollectionVerificationStatus::Confirmed, CollectionVerificationStatus::PartiallyConfirmed];
    }

    /** @return array<int, CollectionVerificationStatus> */
    private function pendingStatuses(): array
    {
        return [
            CollectionVerificationStatus::Pending,
            CollectionVerificationStatus::CheckReceived,
            CollectionVerificationStatus::CheckDeposited,
            CollectionVerificationStatus::CheckClearing,
            CollectionVerificationStatus::NotFound,
        ];
    }
}
