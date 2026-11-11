<?php

namespace App\Filament\Resources\ReceivableDocuments\Pages;

use App\Actions\Portfolio\CreatePortfolioCutoffAction;
use App\Filament\Resources\PortfolioCutoffs\PortfolioCutoffResource;
use App\Filament\Resources\ReceivableDocuments\ReceivableDocumentResource;
use App\Models\Company;
use App\Models\User;
use App\Services\Morfeus\MorfeusLivePortfolio;
use Carbon\CarbonImmutable;
use Filament\Actions\Action;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Pagination\LengthAwarePaginator;

class ListReceivableDocuments extends ListRecords
{
    protected static string $resource = ReceivableDocumentResource::class;

    protected MorfeusLivePortfolio $portfolio;

    protected CreatePortfolioCutoffAction $createPortfolioCutoff;

    public function boot(MorfeusLivePortfolio $portfolio, CreatePortfolioCutoffAction $createPortfolioCutoff): void
    {
        $this->portfolio = $portfolio;
        $this->createPortfolioCutoff = $createPortfolioCutoff;
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordAction(null)
            ->recordUrl(null)
            ->header(fn () => view('filament.portfolio.summary', [
                'summary' => $this->portfolio->summary(
                    $this->activeCompany(),
                    filled($this->tableSearch) ? (string) $this->tableSearch : null,
                    $this->tableFilters ?? [],
                ),
            ]))
            ->records(fn (?string $sortColumn, ?string $sortDirection, ?string $search, array $filters, int $page, int $recordsPerPage): LengthAwarePaginator => $this->portfolio->paginate(
                company: $this->activeCompany(), search: $search, filters: $filters, sortColumn: $sortColumn,
                sortDirection: $sortDirection, page: $page, recordsPerPage: $recordsPerPage,
            ))->columns([
                TextColumn::make('customer_code')->label('Codigo')->sortable(),
                TextColumn::make('customer_identification')->label('Cedula/RUC'),
                TextColumn::make('customer_name')->label('Cliente')->sortable(),
                TextColumn::make('zone_name')->label('Zona')->sortable()->toggleable(),
                TextColumn::make('document_number')->label('Factura')->sortable(),
                TextColumn::make('issued_at')->label('Emision')->date('d/m/Y')->sortable(),
                TextColumn::make('due_at')->label('Vencimiento')->date('d/m/Y')->sortable(),
                TextColumn::make('days_overdue')->label('Dias vencidos')->badge()->color(fn (int $state): string => match (true) {
                    $state > 90 => 'danger', $state > 30 => 'warning', default => 'gray',
                }),
                TextColumn::make('original_amount')->label('Valor original')->money('USD')->sortable(),
                TextColumn::make('current_balance')->label('Saldo')->money('USD')->sortable(),
                TextColumn::make('point_of_sale_id')->label('Punto de venta')->toggleable(isToggledHiddenByDefault: true),
            ])->toolbarActions([
                Action::make('createCutoff')
                    ->label('Generar corte')
                    ->icon('heroicon-o-document-plus')
                    ->visible(fn (): bool => $this->hasActivePortfolioQuery()
                        && (auth()->user()?->can('create_cutoffs') ?? false))
                    ->modalHeading('Generar corte desde la consulta actual')
                    ->modalDescription('El corte incluirá únicamente los documentos del cliente que coincidan con la búsqueda y los filtros activos.')
                    ->modalSubmitActionLabel('Generar corte')
                    ->schema([
                        Select::make('customer_code')
                            ->label('Cliente')
                            ->options(fn (): array => $this->matchingCustomerOptions())
                            ->searchable()
                            ->required(),
                        DatePicker::make('cutoff_date')
                            ->label('Fecha de corte')
                            ->default(today())
                            ->maxDate(today())
                            ->required(),
                        Select::make('assigned_to')
                            ->label('Gestor asignado')
                            ->options(fn (): array => User::query()
                                ->whereHas('companies', fn ($query) => $query->whereKey($this->activeCompany()->id))
                                ->orderBy('name')
                                ->pluck('name', 'id')
                                ->all())
                            ->searchable(),
                        Textarea::make('notes')
                            ->label('Observaciones')
                            ->rows(3),
                    ])
                    ->action(function (array $data): void {
                        $cutoff = $this->createPortfolioCutoff->handleFromMorfeus(
                            company: $this->activeCompany(),
                            customerCode: (int) $data['customer_code'],
                            creator: auth()->user(),
                            cutoffDate: CarbonImmutable::parse($data['cutoff_date']),
                            assignee: filled($data['assigned_to'] ?? null) ? User::query()->findOrFail($data['assigned_to']) : null,
                            notes: $data['notes'] ?? null,
                            search: filled($this->tableSearch) ? (string) $this->tableSearch : null,
                            filters: $this->tableFilters ?? [],
                        );

                        Notification::make()->title('Corte generado correctamente')->success()->send();
                        $this->redirect(PortfolioCutoffResource::getUrl('view', ['record' => $cutoff]));
                    }),
            ])->filters([
                SelectFilter::make('company')
                    ->label('Empresa')
                    ->options(fn (): array => $this->accessibleCompanyOptions())
                    ->searchable()
                    ->preload(),
                Filter::make('date')
                    ->label('Fecha')
                    ->schema([
                        DatePicker::make('from')->label('Fecha desde'),
                        DatePicker::make('until')->label('Fecha hasta'),
                    ])
                    ->columns(2)
                    ->columnSpan(2),
                SelectFilter::make('overdue_days')
                    ->label('Dias vencidos')
                    ->options([
                        8 => '8 a 14 dias',
                        15 => '15 a 29 dias',
                        30 => '30 a 59 dias',
                        60 => '60 a 89 dias',
                        90 => '90 dias o mas',
                    ]),
                SelectFilter::make('zone')
                    ->label('Zona')
                    ->options(fn (): array => $this->portfolio->zones($this->activeCompany()))
                    ->searchable()
                    ->preload(),
                Filter::make('only_overdue')
                    ->label('Solo vencidas')
                    ->modifyFormFieldUsing(fn (Checkbox $field): Checkbox => $field->extraFieldWrapperAttributes([
                        'class' => 'only-overdue-filter',
                    ])),
            ], layout: FiltersLayout::AboveContentCollapsible)
            ->filtersResetAction(fn (Action $action): Action => $action
                ->label('Limpiar todo')
                ->action('removeTableFilters'))
            ->deferFilters(false)
            ->filtersFormColumns(6)->searchable()->searchPlaceholder('Cliente, cedula/RUC o factura')
            ->defaultSort('due_at')->defaultPaginationPageOption(50)->paginationPageOptions([25, 50, 100])
            ->emptyStateHeading('No hay cartera pendiente')
            ->emptyStateDescription('Morfeus no devolvio facturas vigentes con saldo para los filtros seleccionados.');
    }

    protected function getHeaderActions(): array
    {
        return [];
    }

    private function activeCompany(): Company
    {
        $user = auth()->user();
        $query = Company::query()->where('is_active', true);

        if (! $user?->can('manage_companies')) {
            $query->whereHas('users', fn ($query) => $query->whereKey($user?->getKey()));
        }

        $selectedCompanyId = filter_var(
            data_get($this->tableFilters, 'company.value'),
            FILTER_VALIDATE_INT,
        );

        if ($selectedCompanyId !== false) {
            return (clone $query)->findOrFail($selectedCompanyId);
        }

        return (clone $query)->where('code', config('morfeus.active_company_code'))->first()
            ?? $query->orderByDesc(function ($query) use ($user): void {
                $query->select('is_default')
                    ->from('company_user')
                    ->whereColumn('company_user.company_id', 'companies.id')
                    ->where('company_user.user_id', $user?->getKey())
                    ->limit(1);
            })->firstOrFail();
    }

    /** @return array<int, string> */
    private function accessibleCompanyOptions(): array
    {
        $user = auth()->user();

        return Company::query()
            ->where('is_active', true)
            ->when(
                ! $user?->can('manage_companies'),
                fn ($query) => $query->whereHas('users', fn ($query) => $query->whereKey($user?->getKey())),
            )
            ->orderBy('name')
            ->pluck('name', 'id')
            ->all();
    }

    private function hasActivePortfolioQuery(): bool
    {
        return filled($this->tableSearch)
            || filled(data_get($this->tableFilters, 'date.from'))
            || filled(data_get($this->tableFilters, 'date.until'))
            || filled(data_get($this->tableFilters, 'overdue_days.value'))
            || filled(data_get($this->tableFilters, 'zone.value'))
            || (bool) data_get($this->tableFilters, 'only_overdue.isActive', false);
    }

    /** @return array<int, string> */
    private function matchingCustomerOptions(): array
    {
        return $this->portfolio->matchingCustomers(
            $this->activeCompany(),
            filled($this->tableSearch) ? (string) $this->tableSearch : null,
            $this->tableFilters ?? [],
        );
    }
}
