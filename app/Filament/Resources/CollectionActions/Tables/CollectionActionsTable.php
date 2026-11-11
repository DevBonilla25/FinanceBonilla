<?php

namespace App\Filament\Resources\CollectionActions\Tables;

use Filament\Forms\Components\DatePicker;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class CollectionActionsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('managed_at')->label('Fecha')->dateTime('d/m/Y H:i')->sortable(),
                TextColumn::make('company.name')->label('Empresa')->toggleable(),
                TextColumn::make('customer.name')->label('Cliente')->searchable()->sortable(),
                TextColumn::make('notes')
                    ->label('Detalle')
                    ->limit(80)
                    ->lineClamp(2)
                    ->tooltip(fn (TextColumn $column) => $column->getState()),
                TextColumn::make('collector.name')->label('Gestor')->searchable(),
                TextColumn::make('channel')->label('Canal')->badge()->toggleable(),
                TextColumn::make('result')->label('Resultado')->badge(),
                TextColumn::make('reported_amount')->label('Valor reportado')->money('USD'),
                TextColumn::make('next_action_at')->label('Proximo seguimiento')->dateTime('d/m/Y H:i'),
                TextColumn::make('followed_up_at')->label('Seguimiento realizado')->dateTime('d/m/Y H:i')->placeholder('Pendiente')->toggleable(),
            ])
            ->filters([
                SelectFilter::make('collector')->label('Gestor')->relationship('collector', 'name')->searchable()->preload()
                    ->visible(fn (): bool => auth()->user()?->can('assign_cutoffs') ?? false),
                SelectFilter::make('result')->label('Resultado')->options([
                    'no_answer' => 'Sin respuesta', 'contacted' => 'Contactado',
                    'payment_promised' => 'Promesa de pago', 'payment_reported' => 'Pago reportado',
                    'partial_payment' => 'Pago parcial', 'dispute' => 'Reclamo',
                    'rescheduled' => 'Reprogramado', 'refused' => 'Negativa de pago',
                ]),
                Filter::make('managed_at')->label('Fecha de gestión')->schema([
                    DatePicker::make('from')->label('Desde'),
                    DatePicker::make('until')->label('Hasta'),
                ])->query(fn (Builder $query, array $data): Builder => $query
                    ->when($data['from'] ?? null, fn (Builder $query, string $date): Builder => $query->whereDate('managed_at', '>=', $date))
                    ->when($data['until'] ?? null, fn (Builder $query, string $date): Builder => $query->whereDate('managed_at', '<=', $date))),
                Filter::make('pending_follow_up')->label('Seguimientos pendientes')
                    ->query(fn (Builder $query): Builder => $query->whereNotNull('next_action_at')->whereNull('followed_up_at')->where('next_action_at', '<=', now())),
            ])
            ->defaultSort('managed_at', 'desc');
    }
}
