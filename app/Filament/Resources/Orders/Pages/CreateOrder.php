<?php

namespace App\Filament\Resources\Orders\Pages;

use App\Filament\Resources\Orders\OrderResource;
use App\Models\Order;
use App\Services\DeliveryPeriodAvailability;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class CreateOrder extends CreateRecord
{
    protected static string $resource = OrderResource::class;

    protected function handleRecordCreation(array $data): Model
    {
        return DB::transaction(function () use ($data) {
            app(DeliveryPeriodAvailability::class)->validateManualOrder(new Order($data), 'data.delivery_time');

            return parent::handleRecordCreation($data);
        }, attempts: 3);
    }

    protected function afterCreate(): void
    {
        $this->recalculateOrderTotals();
    }

    protected function recalculateOrderTotals(): void
    {
        $order = $this->record;

        // Пересчитываем total для каждого item
        foreach ($order->items as $item) {
            $item->total = $item->price * $item->quantity;
            $item->save();
        }

        // Пересчитываем subtotal и total заказа
        $subtotal = $order->items->sum('total');
        $order->subtotal = $subtotal;
        $order->total = $subtotal - ($order->discount ?? 0) + ($order->delivery_cost ?? 0);
        $order->save();
    }
}
