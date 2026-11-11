<?php

namespace App\Filament\Widgets;

use App\Enums\PaymentPromiseStatus;
use App\Enums\PortfolioCutoffStatus;
use App\Models\CollectionAction;
use App\Models\PaymentPromise;
use App\Models\PortfolioCutoff;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Number;

class CollectionAgendaStats extends StatsOverviewWidget
{
    protected static ?int $sort = 2;

    protected ?string $heading = 'Agenda de cobranza';

    protected ?string $pollingInterval = null;

    protected int|string|array $columnSpan = 'full';

    public static function canView(): bool
    {
        return auth()->user()?->can('manage_collection_actions') ?? false;
    }

    protected function getStats(): array
    {
        $cutoffs = $this->scopeCutoffs(PortfolioCutoff::query());
        $actions = $this->scopeOperationalQuery(CollectionAction::query());
        $promises = $this->scopeOperationalQuery(PaymentPromise::query());

        $pendingFollowUps = (clone $actions)
            ->whereNotNull('next_action_at')
            ->whereNull('followed_up_at');
        $pendingPromises = (clone $promises)->where('status', PaymentPromiseStatus::Pending);

        return [
            Stat::make('Cortes asignados', (string) (clone $cutoffs)
                ->whereNotIn('status', [
                    PortfolioCutoffStatus::Closed,
                    PortfolioCutoffStatus::Cancelled,
                    PortfolioCutoffStatus::Reconciled,
                ])->count())
                ->description('Carga activa de cobranza')
                ->color('primary'),
            Stat::make('Seguimientos para hoy', (string) (clone $pendingFollowUps)
                ->whereBetween('next_action_at', [today(), today()->endOfDay()])
                ->count())
                ->description('Contactos programados')
                ->color('info'),
            Stat::make('Seguimientos atrasados', (string) (clone $pendingFollowUps)
                ->where('next_action_at', '<', today())
                ->count())
                ->description('Requieren atención inmediata')
                ->color('danger'),
            Stat::make('Promesas para hoy', Number::currency((float) (clone $pendingPromises)
                ->whereDate('promised_for', today())
                ->sum('promised_amount'), 'USD'))
                ->description((clone $pendingPromises)->whereDate('promised_for', today())->count().' compromiso(s)')
                ->color('success'),
            Stat::make('Promesas vencidas', Number::currency((float) (clone $pendingPromises)
                ->whereDate('promised_for', '<', today())
                ->sum('promised_amount'), 'USD'))
                ->description((clone $pendingPromises)->whereDate('promised_for', '<', today())->count().' compromiso(s)')
                ->color('warning'),
        ];
    }

    private function scopeCutoffs(Builder $query): Builder
    {
        $user = auth()->user();

        if (! $user?->can('manage_companies')) {
            $query->whereIn('company_id', $user?->companies()->select('companies.id') ?? []);
        }

        return $user?->can('assign_cutoffs')
            ? $query
            : $query->where('assigned_to', $user?->id);
    }

    private function scopeOperationalQuery(Builder $query): Builder
    {
        $user = auth()->user();

        if (! $user?->can('manage_companies')) {
            $query->whereIn('company_id', $user?->companies()->select('companies.id') ?? []);
        }

        return $user?->can('assign_cutoffs')
            ? $query
            : $query->where('collector_id', $user?->id);
    }
}
