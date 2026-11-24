<?php

namespace App\Filament\Resources\ReportedCollections\Tables;

use App\Actions\Collections\ReplaceSupportedCollection;
use App\Actions\Collections\TransitionSupportedCollection;
use App\Enums\CollectionVerificationStatus;
use App\Models\ReportedCollection;
use Filament\Actions\Action;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class ReportedCollectionsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('reported_at')->label('Fecha')->dateTime('d/m/Y H:i')->sortable(),
                TextColumn::make('customer.name')->label('Cliente')->searchable()->sortable(),
                TextColumn::make('collector.name')->label('Gestor')->searchable(),
                TextColumn::make('reported_amount')->label('Respaldado')->money('USD')->sortable(),
                TextColumn::make('confirmed_amount')->label('Confirmado')->money('USD')->sortable(),
                TextColumn::make('payment_method')->label('Forma de pago')->badge(),
                TextColumn::make('reference')->label('Referencia')->searchable(),
                TextColumn::make('verification_status')->label('Estado')->badge(),
            ])
            ->filters([
                SelectFilter::make('verification_status')->label('Estado')->options([
                    'pending' => 'Pendiente', 'confirmed' => 'Confirmado',
                    'partially_confirmed' => 'Confirmado parcialmente', 'not_found' => 'No encontrado',
                    'check_received' => 'Cheque recibido', 'check_deposited' => 'Cheque depositado',
                    'check_clearing' => 'Cheque en compensación', 'rejected' => 'Rechazado',
                    'replaced' => 'Reemplazado', 'cancelled' => 'Anulado',
                ]),
            ])
            ->recordActions([
                ViewAction::make()->label('Detalle'),
                Action::make('evidence')
                    ->label('Respaldo')
                    ->icon('heroicon-o-paper-clip')
                    ->visible(fn (ReportedCollection $record): bool => filled($record->evidence_path))
                    ->url(fn (ReportedCollection $record): string => route('reported-collections.evidence', $record))
                    ->openUrlInNewTab(),
                Action::make('deposit_evidence')
                    ->label('Comprobante de depósito')
                    ->icon('heroicon-o-banknotes')
                    ->visible(fn (ReportedCollection $record): bool => filled($record->deposit_evidence_path))
                    ->url(fn (ReportedCollection $record): string => route('reported-collections.deposit-evidence', $record))
                    ->openUrlInNewTab(),
                Action::make('verify')
                    ->label('Procesar')
                    ->icon('heroicon-o-check-badge')
                    ->visible(fn (ReportedCollection $record): bool => (auth()->user()?->can('reconcile_collections') ?? false)
                        && ! in_array($record->verification_status, [CollectionVerificationStatus::Confirmed, CollectionVerificationStatus::Rejected, CollectionVerificationStatus::Replaced, CollectionVerificationStatus::Cancelled], true))
                    ->schema([
                        Select::make('target_status')->label('Nuevo estado')
                            ->options(fn (ReportedCollection $record): array => match ($record->verification_status) {
                                CollectionVerificationStatus::Pending => ['confirmed' => 'Confirmado', 'partially_confirmed' => 'Confirmado parcialmente', 'rejected' => 'Rechazado', 'cancelled' => 'Anulado'],
                                CollectionVerificationStatus::CheckReceived => ['check_deposited' => 'Cheque depositado', 'rejected' => 'Cheque rechazado', 'cancelled' => 'Anulado'],
                                CollectionVerificationStatus::CheckDeposited => ['check_clearing' => 'En compensación', 'confirmed' => 'Efectivizado', 'rejected' => 'Cheque rechazado'],
                                CollectionVerificationStatus::CheckClearing => ['confirmed' => 'Efectivizado', 'partially_confirmed' => 'Efectivizado parcialmente', 'rejected' => 'Cheque rechazado'],
                                CollectionVerificationStatus::PartiallyConfirmed => ['confirmed' => 'Completar confirmación'],
                                default => [],
                            })->live()->required(),
                        TextInput::make('confirmed_amount')->label('Valor confirmado')->numeric()->type('text')->prefix('$')->minValue(0.01)
                            ->visible(fn (Get $get): bool => in_array($get('target_status'), ['confirmed', 'partially_confirmed'], true))
                            ->required(fn (Get $get): bool => in_array($get('target_status'), ['confirmed', 'partially_confirmed'], true)),
                        TextInput::make('deposit_reference')
                            ->label('Número del comprobante de depósito')
                            ->maxLength(100)
                            ->visible(fn (Get $get): bool => $get('target_status') === 'check_deposited')
                            ->required(fn (Get $get): bool => $get('target_status') === 'check_deposited'),
                        FileUpload::make('deposit_evidence_path')
                            ->label('Respaldo del depósito')
                            ->directory('collection-deposit-evidence')
                            ->visibility('private')
                            ->acceptedFileTypes(['application/pdf', 'image/jpeg', 'image/png', 'image/webp'])
                            ->maxSize(5120)
                            ->visible(fn (Get $get): bool => $get('target_status') === 'check_deposited')
                            ->required(fn (Get $get): bool => $get('target_status') === 'check_deposited'),
                        Textarea::make('notes')->label('Observación')->required(),
                    ])
                    ->action(function (ReportedCollection $record, array $data): void {
                        app(TransitionSupportedCollection::class)->handle(
                            collection: $record,
                            actor: auth()->user(),
                            targetStatus: CollectionVerificationStatus::from($data['target_status']),
                            notes: $data['notes'],
                            confirmedAmount: filled($data['confirmed_amount'] ?? null) ? (float) $data['confirmed_amount'] : null,
                            depositReference: $data['deposit_reference'] ?? null,
                            depositEvidencePath: $data['deposit_evidence_path'] ?? null,
                        );

                        Notification::make()->title('Cobro actualizado')->success()->send();
                    }),
                Action::make('correct')
                    ->label('Corregir cobro')
                    ->icon('heroicon-o-pencil-square')
                    ->color('warning')
                    ->visible(fn (ReportedCollection $record): bool => (auth()->user()?->can('reconcile_collections') ?? false)
                        && (float) $record->confirmed_amount === 0.0
                        && ! in_array($record->verification_status, [
                            CollectionVerificationStatus::Confirmed,
                            CollectionVerificationStatus::PartiallyConfirmed,
                            CollectionVerificationStatus::Cancelled,
                            CollectionVerificationStatus::Replaced,
                        ], true))
                    ->modalHeading('Corregir cobro reportado')
                    ->modalDescription('El registro original quedará como reemplazado y se conservará en el historial de auditoría.')
                    ->schema([
                        TextInput::make('corrected_amount')
                            ->label('Valor correcto')
                            ->default(fn (ReportedCollection $record): string => $record->reported_amount)
                            ->numeric()
                            ->type('text')
                            ->prefix('$')
                            ->minValue(0.01)
                            ->required(),
                        Textarea::make('reason')
                            ->label('Motivo de la corrección')
                            ->required()
                            ->minLength(10),
                    ])
                    ->action(function (ReportedCollection $record, array $data): void {
                        app(ReplaceSupportedCollection::class)->handle(
                            collection: $record,
                            supervisor: auth()->user(),
                            correctedAmount: (float) $data['corrected_amount'],
                            reason: $data['reason'],
                        );

                        Notification::make()
                            ->title('Cobro corregido')
                            ->body('El registro anterior fue reemplazado y los totales del corte se actualizaron.')
                            ->success()
                            ->send();
                    }),
            ])
            ->defaultSort('reported_at', 'desc');
    }
}
