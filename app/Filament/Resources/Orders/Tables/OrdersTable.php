<?php

namespace App\Filament\Resources\Orders\Tables;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Enums\PaymentType;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Select;
use Filament\Tables\Columns\Summarizers\Count;
use Filament\Tables\Columns\Summarizers\Sum;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Carbon\Carbon;

class OrdersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->recordClasses(fn ($record) => match (true) {
                in_array($record->status, ['processing', 'assembling', 'awaiting_delivery', 'delivering'])
                    && $record->delivery_date
                    && $record->delivery_date->endOfDay()->isPast() => 'overdue-order-row',
                default => null,
            })
            ->columns([
                TextColumn::make('order_number')
                    ->label('№')
                    ->searchable()
                    ->sortable()
                    ->description(fn ($record) => $record->created_at->format('d.m.Y H:i')),
                TextColumn::make('city.name')
                    ->label('Город')
                    ->badge()
                    ->color('info')
                    ->toggleable()
                    ->description(fn ($record) => $record->store->address),
//                TextColumn::make('store.address')
//                    ->label('Магазин')
//                    ->badge()
//                    ->color('warning')
//                    ->toggleable(),
                TextColumn::make('user.name')
                    ->label('Заказчик')
                    ->searchable()
                    ->default('—')
                    ->description(fn ($record) => $record->utm_source),
                TextColumn::make('total')
                    ->label('Сумма')
                    ->money('RUB')
                    ->sortable()
                    ->summarize(Sum::make()->label('Сумма')),
                TextColumn::make('status')
                    ->label('Статус')
                    ->badge()
                    ->formatStateUsing(fn (string $state) => OrderStatus::tryFrom($state)?->label() ?? $state)
                    ->color(fn (string $state) => OrderStatus::tryFrom($state)?->color() ?? 'gray'),
                TextColumn::make('payment_status')
                    ->label('Оплата')
                    ->badge()
                    ->formatStateUsing(fn (string $state) => PaymentStatus::tryFrom($state)?->label() ?? $state)
                    ->color(fn (string $state) => PaymentStatus::tryFrom($state)?->color() ?? 'gray'),

            ])
            ->filters([
                SelectFilter::make('status')
                    ->label('Статус')
                    ->options(OrderStatus::options())
                    ->multiple(),
                SelectFilter::make('payment_type')
                    ->label('Тип оплаты')
                    ->options(PaymentType::options()),
                SelectFilter::make('city_id')
                    ->label('Город')
                    ->relationship('city', 'name'),
            ])
            ->recordActions([
                Action::make('change_status')
                    ->label('Статус')
                    ->icon('heroicon-o-arrow-path')
                    ->modalHeading('Сменить статус заказа')
                    ->modalSubmitActionLabel('Сохранить')
                    ->modalCancelActionLabel('Отменить')
                    ->fillForm(fn ($record) => ['status' => $record->status])
                    ->schema([
                        Select::make('status')
                            ->label('Статус')
                            ->options(OrderStatus::options())
                            ->required(),
                    ])
                    ->action(function (array $data, $record): void {
                        $record->update([
                            'status' => $data['status'],
                        ]);
                    }),
                ViewAction::make(),
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make()
                        ->visible(fn () => auth()->user()?->hasRole('super_admin')),
                ]),
            ])
            ->emptyStateHeading('Заказов пока нет')
            ->emptyStateDescription('Когда появятся новые заказы, они отобразятся здесь.')
            ->emptyStateIcon('heroicon-o-shopping-bag');
    }
}
