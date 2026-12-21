<?php

namespace App\Filament\Resources\Orders\Pages;

use App\Enums\OrderStatus;
use App\Enums\PaymentType;
use App\Filament\Resources\Orders\OrderResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs;
use Illuminate\Database\Eloquent\Builder;

class ListOrders extends ListRecords
{
    protected static string $resource = OrderResource::class;

    public function getTabs(): array
    {
        return [
            'all' => Tabs\Tab::make('Все заказы')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->withoutOfflineSales()),
            'in_progress' => Tabs\Tab::make('В работе')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->withoutOfflineSales()->whereNotIn('status', [
                    OrderStatus::NEW->value,
                    OrderStatus::CANCELLED->value,
                    OrderStatus::COMPLETED->value,
                ])),
            'cancelled' => Tabs\Tab::make('Отмененные')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->withoutOfflineSales()->where('status', OrderStatus::CANCELLED->value)),
            'offline_sales' => Tabs\Tab::make('Офлайн-продажи')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('payment_type', PaymentType::OFFLINE_SALE->value)),
        ];
    }

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
