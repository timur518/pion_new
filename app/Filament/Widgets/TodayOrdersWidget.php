<?php

namespace App\Filament\Widgets;

use App\Enums\OrderStatus;
use App\Filament\Resources\Orders\OrderResource;
use App\Models\Order;
use Filament\Tables;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget as BaseWidget;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Facades\Auth;

class TodayOrdersWidget extends BaseWidget
{
    protected static ?int $sort = 2;
    protected int | string | array $columnSpan = 'full';

    protected function getTableHeading(): string
    {
        $user = Auth::user();
        $heading = 'Заказы на сегодня';

        if ($user && $user->hasRole('city_admin') && $user->city) {
            $heading .= ' (' . $user->city->name . ')';
        }

        return $heading;
    }

    public function table(Table $table): Table
    {
        // Global Scope автоматически фильтрует заказы по городу для city_admin
        return $table
            ->heading($this->getTableHeading())
            ->query(
                Order::query()
                    ->whereDate('delivery_date', today())
                    ->whereNotIn('status', [OrderStatus::NEW->value, OrderStatus::CANCELLED->value])
                    ->with(['user', 'city'])
            )
            ->recordUrl(fn (Order $record): string => OrderResource::getUrl('view', ['record' => $record]))
            ->defaultSort('delivery_time', 'asc')
            ->columns([
                TextColumn::make('order_number')
                    ->label('№')
                    ->sortable()
                    ->searchable(),

                TextColumn::make('delivery_time')
                    ->label('Время доставки')
                    ->sortable()
                    ->badge()
                    ->color('info')
                    ->formatStateUsing(function ($record) {
                        return $record->delivery_time ?? '—';
                    }),

                TextColumn::make('city.name')
                    ->label('Город заказа')
                    ->searchable()
                    ->sortable()
                    ->default('—'),

                TextColumn::make('user.name')
                    ->label('Заказчик')
                    ->searchable()
                    ->default('—')
                    ->formatStateUsing(function ($record) {
                        return $record->user?->name ?? $record->recipient_name ?? 'Анонимный';
                    }),

                TextColumn::make('total')
                    ->label('Сумма заказа')
                    ->sortable()
                    ->money('RUB')
                    ->alignEnd(),

                TextColumn::make('status')
                    ->label('Статус заказа')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => OrderStatus::from($state)->label())
                    ->color(fn (string $state): string => OrderStatus::from($state)->color()),
            ])
            ->paginated([10, 25, 50])
            ->poll('30s')
            ->emptyStateHeading('Нет заказов на сегодня')
            ->emptyStateDescription('Заказы с доставкой на сегодня будут отображаться здесь')
            ->emptyStateIcon('heroicon-o-calendar');
    }
}

