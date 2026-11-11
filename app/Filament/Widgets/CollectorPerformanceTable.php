<?php

namespace App\Filament\Widgets;

use App\Services\Collections\CollectionKpiService;
use Carbon\CarbonImmutable;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\Concerns\InteractsWithPageFilters;
use Filament\Widgets\TableWidget;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Number;

class CollectorPerformanceTable extends TableWidget
{
    use InteractsWithPageFilters;

    protected static ?int $sort = 3;

    protected static ?string $heading = 'Rendimiento por gestor';

    protected int|string|array $columnSpan = 'full';

    public static function canView(): bool
    {
        return auth()->user()?->can('view_kpis') ?? false;
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(fn (): Builder => (new CollectionKpiService)->collectorPerformanceQuery(
                auth()->user(),
                $this->referenceDate(),
                $this->period(),
                $this->integerFilter('company_id'),
                $this->integerFilter('collector_id'),
            ))
            ->columns([
                TextColumn::make('name')
                    ->label('Gestor')
                    ->searchable(),
                TextColumn::make('supported_collections_count')
                    ->label('Cobros respaldados')
                    ->numeric()
                    ->alignCenter(),
                TextColumn::make('supported_amount')
                    ->label('Valor respaldado')
                    ->money('USD'),
                TextColumn::make('confirmed_amount')
                    ->label('Valor confirmado')
                    ->money('USD')
                    ->color('success'),
                TextColumn::make('pending_amount')
                    ->label('Pendiente de validar')
                    ->money('USD')
                    ->color('warning'),
                TextColumn::make('rejected_amount')
                    ->label('Rechazado')
                    ->money('USD')
                    ->color('danger'),
                TextColumn::make('effectiveness')
                    ->label('Efectividad')
                    ->state(function ($record): string {
                        $supported = (float) $record->supported_amount;

                        return $supported > 0
                            ? Number::percentage(((float) $record->converted_amount / $supported) * 100, precision: 1)
                            : '—';
                    })
                    ->tooltip('Porcentaje del valor respaldado en el periodo que ya fue confirmado')
                    ->badge()
                    ->color('primary'),
            ])
            ->defaultPaginationPageOption(10)
            ->emptyStateHeading('No existen cobros en el periodo seleccionado')
            ->striped();
    }

    private function referenceDate(): CarbonImmutable
    {
        try {
            return CarbonImmutable::parse($this->pageFilters['reference_date'] ?? today());
        } catch (\Throwable) {
            return CarbonImmutable::today();
        }
    }

    private function period(): string
    {
        $period = $this->pageFilters['period'] ?? null;

        return in_array($period, ['day', 'week', 'month'], true) ? $period : 'month';
    }

    private function integerFilter(string $key): ?int
    {
        $value = filter_var($this->pageFilters[$key] ?? null, FILTER_VALIDATE_INT);

        return $value === false ? null : $value;
    }
}
