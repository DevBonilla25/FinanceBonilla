<?php

namespace App\Filament\Resources\ReportedCollections\Schemas;

use App\Models\PortfolioCutoff;
use App\Models\PortfolioCutoffItem;
use App\Models\ReportedCollection;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;

class ReportedCollectionForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('portfolio_cutoff_id')->label('Corte')
                    ->relationship('cutoff', 'number', fn ($query) => $query
                        ->when(! auth()->user()?->can('assign_cutoffs'), fn ($query) => $query->where('assigned_to', auth()->id()))
                        ->when(! auth()->user()?->can('manage_companies'), fn ($query) => $query->whereIn('company_id', auth()->user()?->companies()->select('companies.id') ?? [])))
                    ->searchable()->preload()->live()->required(),
                DateTimePicker::make('reported_at')->label('Fecha del cobro')->default(now())->required(),
                Select::make('application_mode')
                    ->label('Aplicar el pago a')
                    ->options([
                        'full_cutoff' => 'Todo el corte',
                        'automatic' => 'Distribución automática por antigüedad',
                        'selected' => 'Facturas seleccionadas',
                    ])
                    ->default('automatic')
                    ->live()
                    ->afterStateUpdated(function (?string $state, Get $get, Set $set): void {
                        if ($state !== 'full_cutoff') {
                            return;
                        }

                        $pendingAmount = PortfolioCutoff::query()->whereKey($get('portfolio_cutoff_id'))->value('pending_amount');

                        if ($pendingAmount !== null) {
                            $set('reported_amount', $pendingAmount);
                        }
                    })
                    ->required(),
                TextInput::make('reported_amount')->label('Valor respaldado')->numeric()->type('text')->prefix('$')->minValue(0.01)->required(),
                Select::make('payment_method')->label('Forma de pago')->options([
                    'transfer' => 'Transferencia', 'deposit' => 'Depósito', 'check' => 'Cheque',
                    'cash' => 'Efectivo', 'other' => 'Otro',
                ])->live()->required(),
                TextInput::make('bank_name')->label('Banco')->maxLength(100)
                    ->visible(fn (Get $get): bool => in_array($get('payment_method'), ['transfer', 'deposit', 'check'], true))
                    ->required(fn (Get $get): bool => in_array($get('payment_method'), ['transfer', 'deposit', 'check'], true)),
                TextInput::make('reference')->label('Comprobante o referencia')->maxLength(100)
                    ->visible(fn (Get $get): bool => in_array($get('payment_method'), ['transfer', 'deposit'], true))
                    ->required(fn (Get $get): bool => in_array($get('payment_method'), ['transfer', 'deposit'], true)),
                TextInput::make('check_number')->label('Número de cheque')->maxLength(100)
                    ->visible(fn (Get $get): bool => $get('payment_method') === 'check')
                    ->required(fn (Get $get): bool => $get('payment_method') === 'check'),
                DatePicker::make('check_due_date')->label('Fecha de cobro del cheque')
                    ->visible(fn (Get $get): bool => $get('payment_method') === 'check')
                    ->required(fn (Get $get): bool => $get('payment_method') === 'check'),
                FileUpload::make('evidence_path')->label('Respaldo')
                    ->directory('collection-evidence')->visibility('private')
                    ->acceptedFileTypes(['application/pdf', 'image/jpeg', 'image/png', 'image/webp'])
                    ->maxSize(5120)
                    ->visible(fn (Get $get): bool => in_array($get('payment_method'), ['transfer', 'deposit'], true))
                    ->required(fn (Get $get): bool => in_array($get('payment_method'), ['transfer', 'deposit'], true)),
                Select::make('replacement_of_id')->label('Reemplaza el cobro')
                    ->options(fn (): array => ReportedCollection::query()
                        ->with('customer')
                        ->whereIn('verification_status', ['check_received', 'check_deposited', 'check_clearing', 'rejected'])
                        ->when(! auth()->user()?->can('manage_companies'), fn ($query) => $query->whereIn('company_id', auth()->user()?->companies()->select('companies.id') ?? []))
                        ->orderByDesc('reported_at')->limit(100)
                        ->get()->mapWithKeys(fn (ReportedCollection $record): array => [$record->id => '#'.$record->id.' - '.$record->customer->name.' - $'.$record->reported_amount])->all())
                    ->searchable(),
                Select::make('selected_item_ids')
                    ->label('Facturas a pagar')
                    ->multiple()
                    ->options(fn (Get $get): array => PortfolioCutoffItem::query()
                        ->where('portfolio_cutoff_id', $get('portfolio_cutoff_id'))
                        ->where('pending_amount', '>', 0)
                        ->orderBy('due_at')
                        ->get()
                        ->mapWithKeys(fn (PortfolioCutoffItem $item): array => [
                            $item->id => $item->document_number.' - pendiente $'.$item->pending_amount,
                        ])->all())
                    ->searchable()
                    ->preload()
                    ->helperText('El sistema distribuirá el valor entre las facturas seleccionadas, comenzando por la más antigua.')
                    ->visible(fn (Get $get): bool => $get('application_mode') === 'selected')
                    ->required(fn (Get $get): bool => $get('application_mode') === 'selected')
                    ->columnSpanFull(),
                Textarea::make('notes')->label('Observaciones')->columnSpanFull(),
            ]);
    }
}
