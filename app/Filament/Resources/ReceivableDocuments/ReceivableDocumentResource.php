<?php

namespace App\Filament\Resources\ReceivableDocuments;

use App\Filament\Resources\ReceivableDocuments\Pages\ListReceivableDocuments;
use App\Filament\Resources\ReceivableDocuments\Schemas\ReceivableDocumentForm;
use App\Filament\Resources\ReceivableDocuments\Tables\ReceivableDocumentsTable;
use App\Models\ReceivableDocument;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class ReceivableDocumentResource extends Resource
{
    protected static ?string $model = ReceivableDocument::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    public static function getNavigationLabel(): string
    {
        return 'Cartera general';
    }

    public static function getModelLabel(): string
    {
        return 'documento por cobrar';
    }

    public static function getPluralModelLabel(): string
    {
        return 'cartera';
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

    public static function canViewAny(): bool
    {
        return auth()->user()?->can('view_portfolio') ?? false;
    }

    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery()->with(['company', 'customer']);
        $user = auth()->user();

        return $user?->can('manage_companies')
            ? $query
            : $query->whereIn('company_id', $user?->companies()->select('companies.id') ?? []);
    }

    public static function form(Schema $schema): Schema
    {
        return ReceivableDocumentForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return ReceivableDocumentsTable::configure($table);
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
            'index' => ListReceivableDocuments::route('/'),
        ];
    }
}
