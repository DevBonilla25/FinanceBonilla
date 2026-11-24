<?php

namespace App\Filament\Resources\PaymentPromises\Tables;

use App\Actions\PaymentPromises\CancelPaymentPromise;
use App\Actions\PaymentPromises\ReprogramPaymentPromise;
use App\Enums\PaymentPromiseStatus;
use App\Models\PaymentPromise;
use Carbon\CarbonImmutable;
use Filament\Actions\Action;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class PaymentPromisesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('promised_for')->label('Fecha prometida')->date('d/m/Y')->sortable(),
                TextColumn::make('customer.name')->label('Cliente')->searchable()->sortable(),
                TextColumn::make('collector.name')->label('Gestor')->searchable(),
                TextColumn::make('promised_amount')->label('Prometido')->money('USD')->sortable(),
                TextColumn::make('confirmed_amount')->label('Confirmado')->money('USD')->sortable(),
                TextColumn::make('operational_status')
                    ->label('Estado')
                    ->state(fn (PaymentPromise $record): string => $record->status === PaymentPromiseStatus::Pending && $record->promised_for->isBefore(today())
                        ? PaymentPromiseStatus::Overdue->value
                        : $record->status->value)
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'pending' => 'Pendiente', 'fulfilled' => 'Cumplida',
                        'partially_fulfilled' => 'Cumplida parcialmente', 'overdue' => 'Vencida',
                        'cancelled' => 'Cancelada', 'rescheduled' => 'Reprogramada',
                    })
                    ->color(fn (string $state): string => match ($state) {
                        'fulfilled' => 'success', 'partially_fulfilled' => 'info',
                        'overdue' => 'danger', 'cancelled' => 'danger',
                        'rescheduled' => 'warning', default => 'primary',
                    })
                    ->badge(),
            ])
            ->filters([
                SelectFilter::make('status')->label('Estado')->options([
                    'pending' => 'Pendiente', 'fulfilled' => 'Cumplida',
                    'partially_fulfilled' => 'Cumplida parcialmente',
                    'cancelled' => 'Cancelada', 'rescheduled' => 'Reprogramada',
                ]),
                SelectFilter::make('collector')->label('Gestor')->relationship('collector', 'name')->searchable()->preload()
                    ->visible(fn (): bool => auth()->user()?->can('assign_cutoffs') ?? false),
                Filter::make('promised_for')->label('Fecha prometida')->schema([
                    DatePicker::make('from')->label('Desde'),
                    DatePicker::make('until')->label('Hasta'),
                ])->query(fn (Builder $query, array $data): Builder => $query
                    ->when($data['from'] ?? null, fn (Builder $query, string $date): Builder => $query->whereDate('promised_for', '>=', $date))
                    ->when($data['until'] ?? null, fn (Builder $query, string $date): Builder => $query->whereDate('promised_for', '<=', $date))),
                Filter::make('overdue')->label('Promesas vencidas')
                    ->query(fn (Builder $query): Builder => $query->where('status', 'pending')->whereDate('promised_for', '<', today())),
            ])
            ->recordActions([
                ViewAction::make()->label('Historial'),
                Action::make('reprogram')
                    ->label('Reprogramar')
                    ->icon('heroicon-o-calendar-days')
                    ->visible(fn (PaymentPromise $record): bool => $record->status === PaymentPromiseStatus::Pending)
                    ->schema([
                        DatePicker::make('promised_for')->label('Nueva fecha prometida')->minDate(today())->required(),
                        TextInput::make('promised_amount')
                            ->label('Nuevo valor prometido')
                            ->default(fn (PaymentPromise $record): string => $record->promised_amount)
                            ->numeric()->type('text')->minValue(0.01)->prefix('$')->required(),
                        TextInput::make('expected_payment_method')
                            ->label('Forma de pago esperada')
                            ->default(fn (PaymentPromise $record): ?string => $record->expected_payment_method)
                            ->maxLength(50),
                        Textarea::make('notes')->label('Motivo de reprogramación')->required()->columnSpanFull(),
                    ])
                    ->action(function (PaymentPromise $record, array $data): void {
                        app(ReprogramPaymentPromise::class)->handle(
                            promise: $record,
                            actor: auth()->user(),
                            promisedFor: CarbonImmutable::parse($data['promised_for']),
                            promisedAmount: (float) $data['promised_amount'],
                            notes: $data['notes'],
                            expectedPaymentMethod: filled($data['expected_payment_method'] ?? null) ? $data['expected_payment_method'] : null,
                        );

                        Notification::make()->title('Promesa reprogramada')->success()->send();
                    }),
                Action::make('cancel')
                    ->label('Cancelar')
                    ->icon('heroicon-o-x-circle')
                    ->color('danger')
                    ->visible(fn (PaymentPromise $record): bool => $record->status === PaymentPromiseStatus::Pending)
                    ->requiresConfirmation()
                    ->schema([
                        Textarea::make('notes')->label('Motivo de cancelación')->required(),
                    ])
                    ->action(function (PaymentPromise $record, array $data): void {
                        app(CancelPaymentPromise::class)->handle($record, auth()->user(), $data['notes']);

                        Notification::make()->title('Promesa cancelada')->success()->send();
                    }),
            ])
            ->defaultSort('promised_for');
    }
}
