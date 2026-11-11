<?php

namespace App\Filament\Resources\PaymentPromises;

use App\Filament\Resources\PaymentPromises\Pages\CreatePaymentPromise;
use App\Filament\Resources\PaymentPromises\Pages\ListPaymentPromises;
use App\Filament\Resources\PaymentPromises\Schemas\PaymentPromiseForm;
use App\Filament\Resources\PaymentPromises\Tables\PaymentPromisesTable;
use App\Models\PaymentPromise;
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

class PaymentPromiseResource extends Resource
{
    protected static ?string $model = PaymentPromise::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    public static function getNavigationLabel(): string
    {
        return 'Promesas de pago';
    }

    public static function getModelLabel(): string
    {
        return 'promesa de pago';
    }

    public static function canViewAny(): bool
    {
        return auth()->user()?->can('manage_payment_promises') ?? false;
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
        $query = parent::getEloquentQuery()->with(['company', 'customer', 'collector', 'cutoff', 'rescheduledFrom', 'rescheduledTo', 'events.user']);
        $user = auth()->user();

        if (! $user?->can('assign_cutoffs')) {
            $query->where('collector_id', $user?->id);
        }

        return $query->whereIn('company_id', $user?->companies()->select('companies.id') ?? []);
    }

    public static function form(Schema $schema): Schema
    {
        return PaymentPromiseForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return PaymentPromisesTable::configure($table);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->columns(1)->components([
            Section::make('Promesa de pago')->schema([
                Grid::make(3)->schema([
                    TextEntry::make('customer.name')->label('Cliente'),
                    TextEntry::make('collector.name')->label('Gestor'),
                    TextEntry::make('cutoff.number')->label('Corte')->placeholder('—'),
                    TextEntry::make('status')->label('Estado')->badge(),
                    TextEntry::make('promised_for')->label('Fecha prometida')->date('d/m/Y'),
                    TextEntry::make('promised_amount')->label('Valor prometido')->money('USD'),
                    TextEntry::make('confirmed_amount')->label('Valor confirmado')->money('USD'),
                    TextEntry::make('expected_payment_method')->label('Forma de pago')->placeholder('—'),
                    TextEntry::make('rescheduledFrom.id')->label('Reprogramada desde')->prefix('#')->placeholder('—'),
                    TextEntry::make('rescheduledTo.id')->label('Reprogramada como')->prefix('#')->placeholder('—'),
                ]),
                TextEntry::make('notes')->label('Observaciones')->placeholder('Sin observaciones')->columnSpanFull(),
            ])->columnSpanFull(),
            Section::make('Historial')->schema([
                RepeatableEntry::make('events')
                    ->hiddenLabel()
                    ->schema([
                        TextEntry::make('created_at')->label('Fecha')->dateTime('d/m/Y H:i'),
                        TextEntry::make('user.name')->label('Usuario')->placeholder('Sistema'),
                        TextEntry::make('type')->label('Evento')->badge(),
                        TextEntry::make('new_status')->label('Nuevo estado')->badge(),
                        TextEntry::make('promised_for')->label('Fecha prometida')->date('d/m/Y')->placeholder('—'),
                        TextEntry::make('promised_amount')->label('Valor')->money('USD')->placeholder('—'),
                        TextEntry::make('notes')->label('Detalle')->columnSpanFull()->placeholder('—'),
                    ])
                    ->columns(3),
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
            'index' => ListPaymentPromises::route('/'),
            'create' => CreatePaymentPromise::route('/create'),
        ];
    }
}
