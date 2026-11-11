<?php

namespace App\Filament\Resources\ReportedCollections;

use App\Filament\Resources\ReportedCollections\Pages\CreateReportedCollection;
use App\Filament\Resources\ReportedCollections\Pages\ListReportedCollections;
use App\Filament\Resources\ReportedCollections\Schemas\ReportedCollectionForm;
use App\Filament\Resources\ReportedCollections\Tables\ReportedCollectionsTable;
use App\Models\ReportedCollection;
use BackedEnum;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class ReportedCollectionResource extends Resource
{
    protected static ?string $model = ReportedCollection::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    public static function getNavigationLabel(): string
    {
        return 'Cobros respaldados';
    }

    public static function getModelLabel(): string
    {
        return 'cobro respaldado';
    }

    public static function canViewAny(): bool
    {
        return auth()->user()?->can('report_collections') ?? false;
    }

    public static function canCreate(): bool
    {
        return auth()->user()?->can('report_collections') ?? false;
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
        $query = parent::getEloquentQuery()->with(['customer', 'collector', 'cutoff', 'allocations.cutoffItem', 'events.user']);
        $user = auth()->user();

        if (! $user?->can('reconcile_collections')) {
            $query->where('collector_id', $user?->id);
        }

        return $user?->can('manage_companies')
            ? $query
            : $query->whereIn('company_id', $user?->companies()->select('companies.id') ?? []);
    }

    public static function form(Schema $schema): Schema
    {
        return ReportedCollectionForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return ReportedCollectionsTable::configure($table);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                Section::make('Cobro respaldado')->schema([
                    Grid::make(2)->schema([
                        TextEntry::make('customer.name')->label('Cliente'),
                        TextEntry::make('collector.name')->label('Gestor'),
                        TextEntry::make('cutoff.number')->label('Corte'),
                        TextEntry::make('verification_status')->label('Estado')->badge(),
                        TextEntry::make('reported_amount')->label('Respaldado')->money('USD'),
                        TextEntry::make('confirmed_amount')->label('Confirmado')->money('USD'),
                        TextEntry::make('payment_method')->label('Forma de pago')->badge(),
                        TextEntry::make('reported_at')->label('Fecha')->dateTime('d/m/Y H:i'),
                        TextEntry::make('bank_name')->label('Banco')->placeholder('—'),
                        TextEntry::make('reference')->label('Referencia')->placeholder('—'),
                        TextEntry::make('check_number')->label('Cheque')->placeholder('—'),
                        TextEntry::make('check_due_date')->label('Fecha de cobro')->date('d/m/Y')->placeholder('—'),
                        TextEntry::make('deposit_reference')->label('Comprobante de depósito del cheque')->placeholder('—'),
                        TextEntry::make('deposit_evidence_path')
                            ->label('Respaldo del depósito')
                            ->formatStateUsing(fn (): string => 'Ver comprobante de depósito')
                            ->url(fn (ReportedCollection $record): string => route('reported-collections.deposit-evidence', $record))
                            ->openUrlInNewTab()
                            ->visible(fn (ReportedCollection $record): bool => filled($record->deposit_evidence_path)),
                        TextEntry::make('evidence_path')
                            ->label('Respaldo del pago')
                            ->formatStateUsing(fn (): string => 'Ver comprobante')
                            ->url(fn (ReportedCollection $record): string => route('reported-collections.evidence', $record))
                            ->openUrlInNewTab()
                            ->visible(fn (ReportedCollection $record): bool => filled($record->evidence_path)),
                    ]),
                    TextEntry::make('notes')->label('Observaciones')->placeholder('—')->columnSpanFull(),
                ])->columnSpanFull(),
                Section::make('Facturas')->schema([
                    RepeatableEntry::make('allocations')->hiddenLabel()->schema([
                        TextEntry::make('cutoffItem.document_number')->label('Factura'),
                        TextEntry::make('reported_amount')->label('Respaldado')->money('USD'),
                        TextEntry::make('confirmed_amount')->label('Confirmado')->money('USD'),
                    ])->columns(3),
                ])->columnSpanFull(),
                Section::make('Historial')->schema([
                    RepeatableEntry::make('events')->hiddenLabel()->schema([
                        TextEntry::make('created_at')->label('Fecha')->dateTime('d/m/Y H:i'),
                        TextEntry::make('user.name')->label('Usuario')->placeholder('Sistema'),
                        TextEntry::make('type')->label('Evento')->badge(),
                        TextEntry::make('previous_status')->label('Estado anterior')->badge()->placeholder('—'),
                        TextEntry::make('new_status')->label('Nuevo estado')->badge(),
                        TextEntry::make('confirmed_amount')->label('Confirmado')->money('USD')->placeholder('—'),
                        TextEntry::make('notes')->label('Detalle')->columnSpanFull()->placeholder('—'),
                    ])->columns(3),
                ])->columnSpanFull(),
            ]);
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
            'index' => ListReportedCollections::route('/'),
            'create' => CreateReportedCollection::route('/create'),
        ];
    }
}
