<?php

namespace App\Filament\Resources\Users\RelationManagers;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Filament\Resources\Orders\OrderResource;
use App\Models\Order;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class OrdersRelationManager extends RelationManager
{
    protected static string $relationship = 'orders';

    protected static ?string $title = 'История заказов';

    public static function canViewForRecord(Model $ownerRecord, string $pageClass): bool
    {
        $resource = $pageClass::getResource();

        return $resource::canView($ownerRecord)
            && OrderResource::canViewAny()
            && OrderResource::canView(new Order);
    }

    public function table(Table $table): Table
    {
        abort_unless(static::canViewForRecord($this->getOwnerRecord(), $this->getPageClass()), 403);

        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->whereIn('orders.id', OrderResource::getEloquentQuery()->select('orders.id')))
            ->heading(static::$title)
            ->defaultSort('created_at', 'desc')
            ->recordUrl(fn (Order $record): ?string => OrderResource::canView($record) ? OrderResource::getUrl('view', ['record' => $record]) : null, shouldOpenInNewTab: true)
            ->emptyStateHeading('У пользователя пока нет заказов')
            ->emptyStateIcon('heroicon-o-shopping-bag')
            ->columns([
                TextColumn::make('order_number')->label('№ заказа')->weight('semibold'),
                TextColumn::make('created_at')->label('Дата оформления')->dateTime('d.m.Y H:i')->sortable(),
                TextColumn::make('city.name')->label('Город')->placeholder('—'),
                TextColumn::make('total')->label('Сумма')->money('RUB'),
                TextColumn::make('status')->label('Статус')->badge()
                    ->formatStateUsing(fn (string $state) => OrderStatus::tryFrom($state)?->label() ?? $state)
                    ->color(fn (string $state) => OrderStatus::tryFrom($state)?->color() ?? 'gray'),
                TextColumn::make('payment_status')->label('Оплата')->badge()
                    ->formatStateUsing(fn (string $state) => PaymentStatus::tryFrom($state)?->label() ?? $state)
                    ->color(fn (string $state) => PaymentStatus::tryFrom($state)?->color() ?? 'gray'),
            ]);
    }
}
