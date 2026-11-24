<?php

namespace App\Filament\Resources\PortfolioCutoffs\Pages;

use App\Actions\Collection\RegisterCollectionAction;
use App\Enums\CollectionActionChannel;
use App\Enums\CollectionActionResult;
use App\Enums\CollectionPaymentMethod;
use App\Enums\PortfolioCutoffStatus;
use App\Filament\Resources\PortfolioCutoffs\PortfolioCutoffResource;
use App\Models\PortfolioCutoffItem;
use App\Models\User;
use Carbon\CarbonImmutable;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;

class ViewPortfolioCutoff extends ViewRecord
{
    protected static string $resource = PortfolioCutoffResource::class;

    protected RegisterCollectionAction $registerCollectionAction;

    public function boot(RegisterCollectionAction $registerCollectionAction): void
    {
        $this->registerCollectionAction = $registerCollectionAction;
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('manage')
                ->label('Registrar gestión')
                ->icon('heroicon-o-chat-bubble-left-right')
                ->visible(fn (): bool => (auth()->user()?->can('manage_collection_actions') ?? false)
                    && ! in_array($this->record->status, [PortfolioCutoffStatus::Closed, PortfolioCutoffStatus::Cancelled], true))
                ->modalHeading('Registrar gestión del corte')
                ->modalDescription('La gestión se aplicará al valor total del corte y quedará registrada en el historial. Puedes registrar nuevas gestiones posteriormente.')
                ->schema([
                    Select::make('channel')->label('Canal')->options([
                        'call' => 'Llamada', 'whatsapp' => 'WhatsApp', 'email' => 'Correo',
                        'visit' => 'Visita', 'office' => 'Oficina', 'other' => 'Otro',
                    ])->required(),
                    Select::make('result')->label('Resultado')->options([
                        'no_answer' => 'Sin respuesta', 'contacted' => 'Contactado',
                        'payment_promised' => 'Promesa de pago', 'payment_reported' => 'Pago reportado',
                        'partial_payment' => 'Pago parcial', 'dispute' => 'Reclamo',
                        'documentation_requested' => 'Solicita documentos', 'debt_disputed' => 'Desconoce deuda',
                        'invalid_contact' => 'Contacto inválido', 'rescheduled' => 'Reprogramado',
                        'unreachable' => 'No localizable', 'refused' => 'Negativa de pago',
                    ])->live()->required(),
                    DateTimePicker::make('managed_at')->label('Fecha de gestión')->default(now())->required(),
                    DateTimePicker::make('next_action_at')->label('Próximo seguimiento'),
                    Select::make('application_mode')
                        ->label('Aplicar el pago a')
                        ->options([
                            'full_cutoff' => 'Todo el corte',
                            'automatic' => 'Distribución automática por antigüedad',
                            'selected' => 'Facturas seleccionadas',
                        ])
                        ->default('automatic')
                        ->live()
                        ->afterStateUpdated(function (?string $state, Set $set): void {
                            if ($state === 'full_cutoff') {
                                $set('reported_amount', $this->remainingReportableAmount());
                            }
                        })
                        ->visible(fn (Get $get): bool => in_array($get('result'), ['payment_reported', 'partial_payment'], true))
                        ->required(fn (Get $get): bool => in_array($get('result'), ['payment_reported', 'partial_payment'], true)),
                    TextInput::make('reported_amount')
                        ->label('Valor reportado')
                        ->helperText(fn (): string => 'Disponible por reportar: $'.number_format($this->remainingReportableAmount(), 2))
                        ->numeric()
                        ->type('text')
                        ->minValue(0.01)
                        ->maxValue(fn (): float => $this->remainingReportableAmount())
                        ->visible(fn (Get $get): bool => in_array($get('result'), ['payment_reported', 'partial_payment'], true))
                        ->required(fn (Get $get): bool => in_array($get('result'), ['payment_reported', 'partial_payment'], true))
                        ->prefix('$'),
                    Select::make('payment_method')
                        ->label('Forma de pago')
                        ->options([
                            'transfer' => 'Transferencia',
                            'deposit' => 'Depósito directo',
                            'check' => 'Cheque',
                            'cash' => 'Efectivo',
                            'other' => 'Otro',
                        ])
                        ->live()
                        ->visible(fn (Get $get): bool => in_array($get('result'), ['payment_reported', 'partial_payment'], true))
                        ->required(fn (Get $get): bool => in_array($get('result'), ['payment_reported', 'partial_payment'], true)),
                    TextInput::make('bank_name')
                        ->label('Banco')
                        ->maxLength(100)
                        ->visible(fn (Get $get): bool => in_array($get('payment_method'), ['transfer', 'deposit', 'check'], true))
                        ->required(fn (Get $get): bool => in_array($get('payment_method'), ['transfer', 'deposit', 'check'], true)),
                    TextInput::make('reference')
                        ->label('Número de comprobante')
                        ->maxLength(100)
                        ->visible(fn (Get $get): bool => in_array($get('payment_method'), ['transfer', 'deposit'], true))
                        ->required(fn (Get $get): bool => in_array($get('payment_method'), ['transfer', 'deposit'], true)),
                    TextInput::make('check_number')
                        ->label('Número de cheque')
                        ->maxLength(100)
                        ->visible(fn (Get $get): bool => $get('payment_method') === 'check')
                        ->required(fn (Get $get): bool => $get('payment_method') === 'check'),
                    DatePicker::make('check_due_date')
                        ->label('Fecha de cobro del cheque')
                        ->visible(fn (Get $get): bool => $get('payment_method') === 'check')
                        ->required(fn (Get $get): bool => $get('payment_method') === 'check'),
                    FileUpload::make('evidence_path')
                        ->label('Respaldo del comprobante')
                        ->directory('collection-evidence')
                        ->visibility('private')
                        ->acceptedFileTypes(['application/pdf', 'image/jpeg', 'image/png', 'image/webp'])
                        ->maxSize(5120)
                        ->visible(fn (Get $get): bool => in_array($get('payment_method'), ['transfer', 'deposit'], true))
                        ->required(fn (Get $get): bool => in_array($get('payment_method'), ['transfer', 'deposit'], true)),
                    Select::make('selected_item_ids')
                        ->label('Facturas a pagar')
                        ->multiple()
                        ->options(fn (): array => PortfolioCutoffItem::query()
                            ->whereBelongsTo($this->record, 'cutoff')
                            ->where('pending_amount', '>', 0)
                            ->orderBy('due_at')
                            ->get()
                            ->mapWithKeys(fn (PortfolioCutoffItem $item): array => [
                                $item->id => $item->document_number.' - pendiente $'.$item->pending_amount,
                            ])->all())
                        ->searchable()
                        ->preload()
                        ->helperText('El sistema distribuirá el valor entre las facturas seleccionadas, comenzando por la más antigua.')
                        ->visible(fn (Get $get): bool => $get('application_mode') === 'selected'
                            && in_array($get('result'), ['payment_reported', 'partial_payment'], true))
                        ->required(fn (Get $get): bool => $get('application_mode') === 'selected'
                            && in_array($get('result'), ['payment_reported', 'partial_payment'], true))
                        ->columnSpanFull(),
                    DatePicker::make('promised_for')
                        ->label('Fecha prometida')
                        ->minDate(today())
                        ->visible(fn (Get $get): bool => $get('result') === 'payment_promised')
                        ->required(fn (Get $get): bool => $get('result') === 'payment_promised'),
                    TextInput::make('promised_amount')
                        ->label('Valor prometido')
                        ->numeric()
                        ->type('text')
                        ->minValue(0.01)
                        ->maxValue(fn (): float => $this->remainingReportableAmount())
                        ->visible(fn (Get $get): bool => $get('result') === 'payment_promised')
                        ->required(fn (Get $get): bool => $get('result') === 'payment_promised')
                        ->prefix('$'),
                    TextInput::make('expected_payment_method')
                        ->label('Forma de pago esperada')
                        ->maxLength(50)
                        ->visible(fn (Get $get): bool => $get('result') === 'payment_promised'),
                    Textarea::make('notes')->label('Detalle de la gestión')->required()->columnSpanFull(),
                ])
                ->action(function (array $data): void {
                    $this->registerCollectionAction->handle(
                        cutoff: $this->record,
                        item: null,
                        collector: auth()->user(),
                        channel: CollectionActionChannel::from($data['channel']),
                        result: CollectionActionResult::from($data['result']),
                        managedAt: CarbonImmutable::parse($data['managed_at']),
                        notes: $data['notes'],
                        nextActionAt: filled($data['next_action_at'] ?? null) ? CarbonImmutable::parse($data['next_action_at']) : null,
                        reportedAmount: filled($data['reported_amount'] ?? null) ? (float) $data['reported_amount'] : null,
                        promisedFor: filled($data['promised_for'] ?? null) ? CarbonImmutable::parse($data['promised_for']) : null,
                        promisedAmount: filled($data['promised_amount'] ?? null) ? (float) $data['promised_amount'] : null,
                        expectedPaymentMethod: filled($data['expected_payment_method'] ?? null) ? $data['expected_payment_method'] : null,
                        paymentDetails: in_array($data['result'], ['payment_reported', 'partial_payment'], true) ? [
                            'payment_method' => CollectionPaymentMethod::from($data['payment_method']),
                            'application_mode' => $data['application_mode'],
                            'selected_item_ids' => $data['selected_item_ids'] ?? [],
                            'reference' => $data['reference'] ?? null,
                            'bank_name' => $data['bank_name'] ?? null,
                            'check_number' => $data['check_number'] ?? null,
                            'check_due_date' => filled($data['check_due_date'] ?? null) ? CarbonImmutable::parse($data['check_due_date']) : null,
                            'evidence_path' => $data['evidence_path'] ?? null,
                        ] : null,
                    );

                    Notification::make()->title('Gestión registrada')->success()->send();
                    $this->record->refresh();
                    $this->refreshFormData(['status']);
                }),
            Action::make('assign')
                ->label(fn (): string => $this->record->assigned_to ? 'Reasignar gestor' : 'Asignar gestor')
                ->icon('heroicon-o-user-plus')
                ->visible(fn (): bool => auth()->user()?->can('assign_cutoffs') ?? false)
                ->fillForm(fn (): array => ['assigned_to' => $this->record->assigned_to])
                ->schema([
                    Select::make('assigned_to')
                        ->label('Gestor')
                        ->options(fn (): array => User::query()
                            ->role('gestor')
                            ->whereHas('companies', fn ($query) => $query->whereKey($this->record->company_id))
                            ->orderBy('name')
                            ->pluck('name', 'id')
                            ->all())
                        ->searchable()
                        ->required(),
                ])
                ->action(function (array $data): void {
                    $status = in_array($this->record->status, [PortfolioCutoffStatus::Draft, PortfolioCutoffStatus::Assigned], true)
                        ? PortfolioCutoffStatus::Assigned
                        : $this->record->status;

                    $this->record->update([
                        'assigned_to' => $data['assigned_to'],
                        'assigned_at' => now(),
                        'status' => $status,
                    ]);

                    Notification::make()->title('Gestor asignado')->success()->send();
                    $this->refreshFormData(['assigned_to', 'assigned_at', 'status']);
                }),
        ];
    }

    private function remainingReportableAmount(): float
    {
        $reported = (float) $this->record->reportedCollections()->active()->sum('reported_amount');

        return max(0, (float) $this->record->pending_amount - $reported);
    }
}
