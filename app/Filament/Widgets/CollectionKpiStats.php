<?php

namespace App\Filament\Widgets;

use App\Services\Collections\CollectionKpiService;
use Carbon\CarbonImmutable;
use Filament\Widgets\Concerns\InteractsWithPageFilters;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Number;

class CollectionKpiStats extends StatsOverviewWidget
{
    use InteractsWithPageFilters;

    protected static ?int $sort = 1;

    protected ?string $heading = 'Resultados de cobranza';

    protected ?string $pollingInterval = null;

    protected int|string|array $columnSpan = 'full';

    public static function canView(): bool
    {
        return auth()->user()?->can('view_kpis') ?? false;
    }

    protected function getStats(): array
    {
        $period = in_array($this->pageFilters['period'] ?? null, ['day', 'week', 'month'], true)
            ? $this->pageFilters['period']
            : 'month';
        $referenceDate = $this->referenceDate();
        $summary = (new CollectionKpiService)->summary(
            auth()->user(),
            $referenceDate,
            $period,
            $this->integerFilter('company_id'),
            $this->integerFilter('collector_id'),
        );
        $periodLabel = match ($period) {
            'day' => 'del día',
            'week' => 'de la semana',
            default => 'del mes',
        };

        return [
            Stat::make('Confirmado hoy', Number::currency($summary['confirmed_today'], 'USD'))
                ->description($referenceDate->format('d/m/Y'))
                ->color('success'),
            Stat::make('Confirmado en la semana', Number::currency($summary['confirmed_week'], 'USD'))
                ->description($referenceDate->startOfWeek()->format('d/m').' – '.$referenceDate->endOfWeek()->format('d/m/Y'))
                ->color('success'),
            Stat::make('Confirmado en el mes', Number::currency($summary['confirmed_month'], 'USD'))
                ->description(ucfirst($referenceDate->translatedFormat('F Y')))
                ->color('success'),
            Stat::make('Respaldado '.$periodLabel, Number::currency($summary['supported'], 'USD'))
                ->description($summary['supported_count'].' cobro(s) registrado(s)')
                ->color('info'),
            Stat::make('Pendiente de validar', Number::currency($summary['pending'], 'USD'))
                ->description($summary['pending_count'].' cobro(s) '.$periodLabel)
                ->color('warning'),
            Stat::make('Rechazado', Number::currency($summary['rejected'], 'USD'))
                ->description($summary['rejected_count'].' cobro(s) '.$periodLabel)
                ->color('danger'),
        ];
    }

    private function referenceDate(): CarbonImmutable
    {
        try {
            return CarbonImmutable::parse($this->pageFilters['reference_date'] ?? today());
        } catch (\Throwable) {
            return CarbonImmutable::today();
        }
    }

    private function integerFilter(string $key): ?int
    {
        $value = filter_var($this->pageFilters[$key] ?? null, FILTER_VALIDATE_INT);

        return $value === false ? null : $value;
    }
}
