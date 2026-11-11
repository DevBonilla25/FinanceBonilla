<?php

namespace App\Filament\Resources\CollectionActions;

use App\Filament\Resources\CollectionActions\Pages\CreateCollectionAction;
use App\Filament\Resources\CollectionActions\Pages\ListCollectionActions;
use App\Filament\Resources\CollectionActions\Schemas\CollectionActionForm;
use App\Filament\Resources\CollectionActions\Tables\CollectionActionsTable;
use App\Models\CollectionAction;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class CollectionActionResource extends Resource
{
    protected static ?string $model = CollectionAction::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    public static function getNavigationLabel(): string
    {
        return 'Gestiones de cobranza';
    }

    public static function getModelLabel(): string
    {
        return 'gestion de cobranza';
    }

    public static function getPluralModelLabel(): string
    {
        return 'gestiones de cobranza';
    }

    public static function canViewAny(): bool
    {
        return auth()->user()?->can('manage_collection_actions') ?? false;
    }

    public static function canCreate(): bool
    {
        return false;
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
        $query = parent::getEloquentQuery()->with(['company', 'customer', 'collector']);
        $user = auth()->user();

        if (! $user?->can('assign_cutoffs')) {
            $query->where('collector_id', $user?->id);
        }

        return $query->whereIn('company_id', $user?->companies()->select('companies.id') ?? []);
    }

    public static function form(Schema $schema): Schema
    {
        return CollectionActionForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return CollectionActionsTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListCollectionActions::route('/'),
            'create' => CreateCollectionAction::route('/create'),
        ];
    }
}
