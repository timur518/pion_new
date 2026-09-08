<?php

namespace App\Filament\Resources\Orders\Tables;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Enums\PaymentType;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\Summarizers\Count;
use Filament\Tables\Columns\Summarizers\Sum;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\Indicator;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;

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
                    ->description(fn ($record) => $record->promo_code ? 'Промокод: ' . $record->promo_code : null)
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
                Filter::make('created_at')
                    ->label('Дата создания заказа')
                    ->schema([
                        Grid::make(2)
                            ->schema([
                                DatePicker::make('created_from')
                                    ->label('Дата с')
                                    ->native(false),
                                DatePicker::make('created_to')
                                    ->label('Дата по')
                                    ->native(false),
                            ]),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return $query
                            ->when(
                                $data['created_from'] ?? null,
                                fn (Builder $query, $date): Builder => $query->whereDate('created_at', '>=', $date),
                            )
                            ->when(
                                $data['created_to'] ?? null,
                                fn (Builder $query, $date): Builder => $query->whereDate('created_at', '<=', $date),
                            );
                    })
                    ->indicateUsing(function (array $data): array {
                        $indicators = [];

                        if ($data['created_from'] ?? null) {
                            $indicators[] = Indicator::make('Создан с ' . Carbon::parse($data['created_from'])->format('d.m.Y'))
                                ->removeField('created_from');
                        }

                        if ($data['created_to'] ?? null) {
                            $indicators[] = Indicator::make('Создан по ' . Carbon::parse($data['created_to'])->format('d.m.Y'))
                                ->removeField('created_to');
                        }

                        return $indicators;
                    }),
                Filter::make('delivery_date')
                    ->label('Дата доставки заказа')
                    ->schema([
                        Grid::make(2)
                            ->schema([
                                DatePicker::make('delivery_from')
                                    ->label('Дата с')
                                    ->native(false),
                                DatePicker::make('delivery_to')
                                    ->label('Дата по')
                                    ->native(false),
                            ]),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return $query
                            ->when(
                                $data['delivery_from'] ?? null,
                                fn (Builder $query, $date): Builder => $query->whereDate('delivery_date', '>=', $date),
                            )
                            ->when(
                                $data['delivery_to'] ?? null,
                                fn (Builder $query, $date): Builder => $query->whereDate('delivery_date', '<=', $date),
                            );
                    })
                    ->indicateUsing(function (array $data): array {
                        $indicators = [];

                        if ($data['delivery_from'] ?? null) {
                            $indicators[] = Indicator::make('Доставка с ' . Carbon::parse($data['delivery_from'])->format('d.m.Y'))
                                ->removeField('delivery_from');
                        }

                        if ($data['delivery_to'] ?? null) {
                            $indicators[] = Indicator::make('Доставка по ' . Carbon::parse($data['delivery_to'])->format('d.m.Y'))
                                ->removeField('delivery_to');
                        }

                        return $indicators;
                    }),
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
            ->filtersFormColumns(2)
            ->filtersFormSchema(fn (array $filters): array => [
                Section::make('Фильтры по датам')
                    ->schema([
                        $filters['created_at'],
                        $filters['delivery_date'],
                    ])
                    ->columns(1)
                    ->columnSpanFull(),
                $filters['status'],
                $filters['payment_type'],
                $filters['city_id'],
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
