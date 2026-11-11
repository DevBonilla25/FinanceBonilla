<?php

namespace App\Services\Morfeus;

use App\Models\Company;
use Carbon\CarbonImmutable;
use Illuminate\Database\Query\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class MorfeusLivePortfolio
{
    /** @var array<int, int|null> */
    private const OVERDUE_RANGES = [
        8 => 14,
        15 => 29,
        30 => 59,
        60 => 89,
        90 => null,
    ];

    /**
     * @param  array<string, array<string, mixed>>  $filters
     * @return array{total_balance: float, overdue_balance: float, not_due_balance: float, documents: int}
     */
    public function summary(Company $company, ?string $search, array $filters): array
    {
        $query = $this->baseQuery($company);
        $this->applySearch($query, $search);
        $this->applyFilters($query, $filters);
        $today = $this->formatDateForConnection($query, today());

        $summary = $query
            ->selectRaw('COUNT(invoice.eIdDoc) as documents')
            ->selectRaw('COALESCE(SUM(invoice.dSaldo), 0) as total_balance')
            ->selectRaw(
                'COALESCE(SUM(CASE WHEN invoice.fFechaVencimiento < ? THEN invoice.dSaldo ELSE 0 END), 0) as overdue_balance',
                [$today],
            )
            ->first();
        $totalBalance = (float) $summary->total_balance;
        $overdueBalance = (float) $summary->overdue_balance;

        return [
            'total_balance' => $totalBalance,
            'overdue_balance' => $overdueBalance,
            'not_due_balance' => $totalBalance - $overdueBalance,
            'documents' => (int) $summary->documents,
        ];
    }

    /**
     * @param  array<string, array<string, mixed>>  $filters
     * @return LengthAwarePaginator<int, array<string, mixed>>
     */
    public function paginate(Company $company, ?string $search, array $filters, ?string $sortColumn, ?string $sortDirection, int $page, int $recordsPerPage): LengthAwarePaginator
    {
        $query = $this->baseQuery($company);
        $this->applySearch($query, $search);
        $this->applyFilters($query, $filters);

        $total = (clone $query)->count('invoice.eIdDoc');
        $sorts = [
            'customer_code' => 'customer.eCodigo',
            'document_number' => 'invoice.aSecuencia', 'issued_at' => 'invoice.fFecha',
            'due_at' => 'invoice.fFechaVencimiento', 'original_amount' => 'invoice.dTotal',
            'current_balance' => 'invoice.dSaldo', 'customer_name' => 'customer.aNombre',
            'zone_name' => 'zone.aDescripcion',
        ];
        $sort = $sorts[$sortColumn ?? ''] ?? 'invoice.fFechaVencimiento';
        $direction = $sortDirection === 'desc' ? 'desc' : 'asc';
        $grammar = $query->getGrammar();
        $orderBy = sprintf(
            '%s %s, %s asc',
            $grammar->wrap($sort),
            $direction,
            $grammar->wrap('invoice.eIdDoc'),
        );
        $firstRow = (($page - 1) * $recordsPerPage) + 1;
        $lastRow = $page * $recordsPerPage;

        $rankedQuery = $query->select([
            'invoice.eIdDoc as id', 'invoice.eCliente as customer_code',
            'invoice.aSecuencia as document_sequence', 'invoice.eNumeroFactura as invoice_number',
            'invoice.fFecha as issued_at', 'invoice.fFechaVencimiento as due_at',
            'invoice.dTotal as original_amount', 'invoice.dSaldo as current_balance',
            'invoice.ePtoVta as point_of_sale_id', 'customer.aCedRuc as customer_identification',
            'customer.aNombre as customer_name', 'customer.aRazonSocial as customer_business_name',
            'zone.aDescripcion as zone_name',
        ])->selectRaw('ROW_NUMBER() OVER (ORDER BY '.$orderBy.') as portfolio_row_number');

        $records = $query->getConnection()->query()
            ->fromSub($rankedQuery, 'ranked_portfolio')
            ->whereBetween('portfolio_row_number', [$firstRow, $lastRow])
            ->orderBy('portfolio_row_number')
            ->get()
            ->map(function (object $record): array {
                $dueAt = filled($record->due_at) ? CarbonImmutable::parse($record->due_at) : null;

                return [
                    'id' => (int) $record->id,
                    'customer_code' => (int) $record->customer_code,
                    'customer_identification' => trim((string) $record->customer_identification),
                    'customer_name' => trim((string) ($record->customer_name ?: $record->customer_business_name)),
                    'document_number' => filled($record->document_sequence) ? trim((string) $record->document_sequence) : (string) $record->invoice_number,
                    'issued_at' => $record->issued_at,
                    'due_at' => $record->due_at,
                    'days_overdue' => $dueAt?->isBefore(today()) ? (int) $dueAt->startOfDay()->diffInDays(today()) : 0,
                    'original_amount' => (float) $record->original_amount,
                    'current_balance' => (float) $record->current_balance,
                    'zone_name' => trim((string) $record->zone_name),
                    'point_of_sale_id' => $record->point_of_sale_id,
                ];
            })->keyBy('id');

        return new LengthAwarePaginator(items: $records, total: $total, perPage: $recordsPerPage, currentPage: $page);
    }

    /** @return array<int, string> */
    public function zones(Company $company): array
    {
        $cacheKey = 'morfeus.portfolio.zones.'.($company->getKey() ?? $company->code);

        return Cache::remember($cacheKey, now()->addHour(), fn (): array => $this->baseQuery($company)
            ->whereNotNull('zone.eCodigo')
            ->select(['zone.eCodigo', 'zone.aDescripcion'])
            ->distinct()
            ->orderBy('zone.aDescripcion')
            ->get()
            ->mapWithKeys(fn (object $zone): array => [(int) $zone->eCodigo => trim((string) $zone->aDescripcion)])
            ->all());
    }

    /**
     * @param  array<string, array<string, mixed>>  $filters
     * @return array<int, string>
     */
    public function matchingCustomers(Company $company, ?string $search, array $filters): array
    {
        $query = $this->baseQuery($company);
        $this->applySearch($query, $search);
        $this->applyFilters($query, $filters);

        return $query
            ->select([
                'customer.eCodigo as customer_code',
                'customer.aCedRuc as customer_identification',
                'customer.aNombre as customer_name',
                'customer.aRazonSocial as customer_business_name',
            ])
            ->distinct()
            ->orderBy('customer.aNombre')
            ->get()
            ->mapWithKeys(function (object $customer): array {
                $name = trim((string) ($customer->customer_name ?: $customer->customer_business_name));
                $identification = trim((string) $customer->customer_identification);
                $label = filled($identification) ? $name.' · '.$identification : $name;

                return [(int) $customer->customer_code => $label];
            })
            ->all();
    }

    /**
     * @param  array<string, array<string, mixed>>  $filters
     * @return Collection<int, array<string, mixed>>
     */
    public function customerSnapshot(
        Company $company,
        int $customerCode,
        CarbonImmutable $cutoffDate,
        ?string $search = null,
        array $filters = [],
    ): Collection {
        $query = $this->baseQuery($company);
        $this->applySearch($query, $search);
        $this->applyFilters($query, $filters);
        $query->where('invoice.eCliente', $customerCode)
            ->whereDate('invoice.fFecha', '<=', $this->formatDateForConnection($query, $cutoffDate));

        return $query
            ->select([
                'invoice.eIdDoc as id', 'invoice.eCliente as customer_code',
                'invoice.aSecuencia as document_sequence', 'invoice.eNumeroFactura as invoice_number',
                'invoice.fFecha as issued_at', 'invoice.fFechaVencimiento as due_at',
                'invoice.dTotal as original_amount', 'invoice.dSaldo as current_balance',
                'invoice.ePtoVta as point_of_sale_id', 'invoice.aEstado as source_status',
                'customer.aCedRuc as customer_identification', 'customer.aNombre as customer_name',
                'customer.aRazonSocial as customer_business_name',
            ])
            ->orderBy('invoice.fFechaVencimiento')
            ->orderBy('invoice.eIdDoc')
            ->get()
            ->map(fn (object $record): array => [
                'id' => (int) $record->id,
                'customer_code' => (int) $record->customer_code,
                'customer_identification' => trim((string) $record->customer_identification),
                'customer_name' => trim((string) ($record->customer_name ?: $record->customer_business_name)),
                'customer_business_name' => trim((string) $record->customer_business_name),
                'document_number' => filled($record->document_sequence) ? trim((string) $record->document_sequence) : (string) $record->invoice_number,
                'issued_at' => $record->issued_at,
                'due_at' => $record->due_at,
                'original_amount' => (float) $record->original_amount,
                'current_balance' => (float) $record->current_balance,
                'point_of_sale_id' => $record->point_of_sale_id,
                'source_status' => trim((string) $record->source_status),
            ]);
    }

    private function baseQuery(Company $company): Builder
    {
        $connection = DB::connection($company->morfeus_connection);
        $prefix = $connection->getDriverName() === 'sqlsrv' ? 'dbo.' : '';

        return $connection->table($prefix.'Ven_CabFactura as invoice')
            ->leftJoin($prefix.'Ven_Cliente as customer', 'customer.eCodigo', '=', 'invoice.eCliente')
            ->leftJoin($prefix.'Gen_Zona as zone', 'zone.eCodigo', '=', 'customer.eZona')
            ->whereIn('invoice.aEstado', config('morfeus.open_receivable_statuses'))
            ->where('invoice.dSaldo', '>', 0);
    }

    private function applySearch(Builder $query, ?string $search): void
    {
        if (blank($search)) {
            return;
        }

        $term = '%'.trim($search).'%';
        $query->where(function (Builder $query) use ($term): void {
            $query->where('invoice.aSecuencia', 'like', $term)
                ->orWhere('customer.aCedRuc', 'like', $term)->orWhere('customer.aNombre', 'like', $term)
                ->orWhere('customer.aRazonSocial', 'like', $term)
                ->orWhereRaw('CAST(invoice.eNumeroFactura AS varchar(50)) LIKE ?', [$term])
                ->orWhereRaw('CAST(customer.eCodigo AS varchar(50)) LIKE ?', [$term]);
        });
    }

    /** @param array<string, array<string, mixed>> $filters */
    private function applyFilters(Builder $query, array $filters): void
    {
        $overdueDays = (int) data_get($filters, 'overdue_days.value');
        $onlyOverdue = (bool) data_get($filters, 'only_overdue.isActive', false);
        $from = $this->formatDateForConnection($query, data_get($filters, 'date.from'));
        $until = $this->formatDateForConnection($query, data_get($filters, 'date.until'));
        $today = $this->formatDateForConnection($query, today());
        $hasOverdueRange = array_key_exists($overdueDays, self::OVERDUE_RANGES);
        $latestDueDate = $hasOverdueRange
            ? $this->formatDateForConnection($query, today()->subDays($overdueDays))
            : null;
        $maximumOverdueDays = self::OVERDUE_RANGES[$overdueDays] ?? null;
        $earliestDueDate = $maximumOverdueDays !== null
            ? $this->formatDateForConnection($query, today()->subDays($maximumOverdueDays))
            : null;

        $query->when(data_get($filters, 'zone.value'), fn (Builder $query, mixed $zone): Builder => $query->where('customer.eZona', $zone))
            ->when($from, fn (Builder $query): Builder => $query->whereDate('invoice.fFecha', '>=', $from))
            ->when($until, fn (Builder $query): Builder => $query->whereDate('invoice.fFecha', '<=', $until))
            ->when($onlyOverdue, fn (Builder $query): Builder => $query->whereDate('invoice.fFechaVencimiento', '<', $today))
            ->when($earliestDueDate, fn (Builder $query): Builder => $query->whereDate('invoice.fFechaVencimiento', '>=', $earliestDueDate))
            ->when($latestDueDate, fn (Builder $query): Builder => $query->whereDate('invoice.fFechaVencimiento', '<=', $latestDueDate));
    }

    private function formatDateForConnection(Builder $query, mixed $date): ?string
    {
        if (blank($date)) {
            return null;
        }

        $parsedDate = CarbonImmutable::parse((string) $date);

        return $query->getConnection()->getDriverName() === 'sqlsrv'
            ? $parsedDate->format('Ymd')
            : $parsedDate->toDateString();
    }
}
