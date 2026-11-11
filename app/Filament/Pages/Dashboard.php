<?php

namespace App\Filament\Pages;

use App\Models\Company;
use App\Models\User;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Pages\Dashboard as BaseDashboard;
use Filament\Pages\Dashboard\Concerns\HasFiltersForm;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Builder;

class Dashboard extends BaseDashboard
{
    use HasFiltersForm;

    protected static ?string $title = 'Panel financiero';

    public function getColumns(): int|array
    {
        return 1;
    }

    public function filtersForm(Schema $schema): Schema
    {
        $user = auth()->user();
        $accessibleCompanyIds = $user?->can('manage_companies')
            ? Company::query()->select('id')
            : $user?->companies()->select('companies.id');
        $canCompareCollectors = $user?->can('assign_cutoffs') || $user?->can('manage_companies');

        return $schema->components([
            Section::make('Filtros de indicadores')
                ->description('Los valores se actualizan para la empresa, el gestor y la fecha seleccionados.')
                ->schema([
                    Select::make('company_id')
                        ->label('Empresa')
                        ->options(Company::query()
                            ->whereIn('id', $accessibleCompanyIds ?? [])
                            ->where('is_active', true)
                            ->orderBy('name')
                            ->pluck('name', 'id'))
                        ->placeholder('Todas las empresas')
                        ->searchable(),
                    Select::make('collector_id')
                        ->label('Gestor')
                        ->options($canCompareCollectors
                            ? User::query()
                                ->whereHas('reportedCollections', fn (Builder $query): Builder => $query
                                    ->whereIn('company_id', $accessibleCompanyIds ?? []))
                                ->orderBy('name')
                                ->pluck('name', 'id')
                            : ($user ? [$user->id => $user->name] : []))
                        ->placeholder('Todos los gestores')
                        ->searchable(),
                    DatePicker::make('reference_date')
                        ->label('Fecha de referencia')
                        ->default(today())
                        ->native(false),
                    Select::make('period')
                        ->label('Detalle por periodo')
                        ->options([
                            'day' => 'Día',
                            'week' => 'Semana',
                            'month' => 'Mes',
                        ])
                        ->default('month')
                        ->selectablePlaceholder(false),
                ])
                ->columns([
                    'default' => 1,
                    'md' => 2,
                    'xl' => 4,
                ])
                ->columnSpanFull(),
        ]);
    }
}
