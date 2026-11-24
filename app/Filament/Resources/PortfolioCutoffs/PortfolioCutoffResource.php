<?php

namespace App\Filament\Resources\PortfolioCutoffs;

use App\Filament\Resources\PortfolioCutoffs\Pages\CreatePortfolioCutoff;
use App\Filament\Resources\PortfolioCutoffs\Pages\ListPortfolioCutoffs;
use App\Filament\Resources\PortfolioCutoffs\Pages\ViewPortfolioCutoff;
use App\Filament\Resources\PortfolioCutoffs\RelationManagers\ActionsRelationManager;
use App\Filament\Resources\PortfolioCutoffs\RelationManagers\ItemsRelationManager;
use App\Filament\Resources\PortfolioCutoffs\Schemas\PortfolioCutoffForm;
use App\Filament\Resources\PortfolioCutoffs\Tables\PortfolioCutoffsTable;
use App\Models\PortfolioCutoff;
use BackedEnum;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class PortfolioCutoffResource extends Resource
{
    protected static ?string $model = PortfolioCutoff::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    public static function getNavigationLabel(): string
    {
        return 'Cortes de cartera';
    }

    public static function getModelLabel(): string
    {
        return 'corte de cartera';
    }

    public static function getPluralModelLabel(): string
    {
        return 'cortes de cartera';
    }

    public static function canViewAny(): bool
    {
        return auth()->user()?->can('view_portfolio') ?? false;
    }

    public static function canCreate(): bool
    {
        return auth()->user()?->can('create_cutoffs') ?? false;
    }

    public static function canEdit($record): bool
    {
        return false;
    }

    public static function canDelete($record): bool
    {
        return false;
    }

    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery()->with(['company', 'customer', 'assignee']);
        $user = auth()->user();

        return $user?->can('manage_companies')
            ? $query
            : $query->whereIn('company_id', $user?->companies()->select('companies.id') ?? []);
    }

    public static function form(Schema $schema): Schema
    {
        return PortfolioCutoffForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return PortfolioCutoffsTable::configure($table);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->columns(1)->components([
            Section::make('Resumen del corte')
                ->schema([
                    Grid::make(5)->schema([
                        TextEntry::make('number')->label('Corte'),
                        TextEntry::make('cutoff_date')->label('Fecha')->date('d/m/Y'),
                        TextEntry::make('status')->label('Estado')->badge(),
                        TextEntry::make('assignee.name')->label('Gestor')->placeholder('Sin asignar'),
                        TextEntry::make('total_amount')->label('Total al corte')->money('USD'),
                        TextEntry::make('overdue_amount')->label('Vencido')->money('USD'),
                        TextEntry::make('reported_total')
                            ->label('Cobro reportado')
                            ->state(fn (PortfolioCutoff $record): float => (float) $record->reportedCollections()->active()->sum('reported_amount'))
                            ->money('USD'),
                        TextEntry::make('confirmed_collected_amount')->label('Cobro confirmado')->money('USD'),
                        TextEntry::make('pending_amount')->label('Pendiente confirmado')->money('USD'),
                    ]),
                ])->columnSpanFull(),
            Section::make('Cliente')
                ->schema([
                    Grid::make(3)->schema([
                        TextEntry::make('customer.identification')->label('Cédula/RUC'),
                        TextEntry::make('customer.name')->label('Nombre'),
                        TextEntry::make('customer.business_name')->label('Razón social')->placeholder('—'),
                    ]),
                    TextEntry::make('notes')->label('Observaciones')->placeholder('Sin observaciones')->columnSpanFull(),
                ])->columnSpanFull(),
        ]);
    }

    public static function getRelations(): array
    {
        return [
            ItemsRelationManager::class,
            ActionsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPortfolioCutoffs::route('/'),
            'create' => CreatePortfolioCutoff::route('/create'),
            'view' => ViewPortfolioCutoff::route('/{record}'),
        ];
    }
}
