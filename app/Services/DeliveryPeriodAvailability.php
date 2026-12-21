<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Enums\PaymentType;
use App\Models\Order;
use App\Models\Store;
use App\Scopes\CityScope;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

class DeliveryPeriodAvailability
{
    public const UNAVAILABLE_MESSAGE = 'Выбранный период доставки больше недоступен. Выберите другое время.';

    public function availablePeriods(Store $store, string $date, Collection $periods): Collection
    {
        $limits = $periods->whereNotNull('order_limit')->groupBy('time_range')
            ->map(fn (Collection $matching) => $matching->min('order_limit'));

        if ($limits->isEmpty()) {
            return $periods;
        }

        $counts = $this->ordersForDate($store, $date)
            ->whereIn('delivery_time', $limits->keys())
            ->selectRaw('delivery_time, COUNT(*) AS order_count')
            ->groupBy('delivery_time')
            ->pluck('order_count', 'delivery_time');

        return $periods->reject(fn ($period) => $limits->has($period->time_range)
            && $counts->get($period->time_range, 0) >= $limits->get($period->time_range));
    }

    /** Call inside the transaction that saves the order. */
    public function rejectionReason(Store $store, string $date, string $time, bool $requireListedPeriod = true): ?string
    {
        $periods = $store->deliveryPeriods()->get(['time_range', 'order_limit']);

        if ($periods->whereNotNull('order_limit')->isEmpty()) {
            return null;
        }

        $matching = $periods->whereStrict('time_range', $time);
        if ($matching->isEmpty()) {
            return $requireListedPeriod ? 'delivery_period_unavailable' : null;
        }

        if ($matching->whereNotNull('order_limit')->isEmpty()) {
            return null;
        }

        // Lock the store until commit. Use locking reads to see orders committed while waiting,
        // even when an earlier query already established a MySQL transaction snapshot.
        Store::query()->whereKey($store->id)->lockForUpdate()->firstOrFail(['id']);
        $currentPeriods = $store->deliveryPeriods()->where('time_range', $time)
            ->lockForUpdate()->get(['time_range', 'order_limit'])->whereStrict('time_range', $time);
        $limit = $currentPeriods->whereNotNull('order_limit')->min('order_limit');

        if ($limit === null) {
            return $currentPeriods->isEmpty() && $requireListedPeriod ? 'delivery_period_unavailable' : null;
        }

        $count = $this->ordersForDate($store, $date)->where('delivery_time', $time)
            ->limit($limit)->lockForUpdate()->pluck('id')->count();

        return $count >= $limit ? 'delivery_period_full' : null;
    }

    /** Call inside the transaction that saves a manual order or reschedules it. */
    public function validateManualOrder(Order $order, string $errorField): void
    {
        if ($order->payment_type === PaymentType::OFFLINE_SALE->value
            || $order->status === OrderStatus::CANCELLED->value || !$order->store_id || !$order->delivery_date || !$order->delivery_time) {
            return;
        }

        if ($order->exists && !$order->isDirty(['store_id', 'delivery_date', 'delivery_time'])
            && $order->getOriginal('payment_type') !== PaymentType::OFFLINE_SALE->value
            && $order->getOriginal('status') !== OrderStatus::CANCELLED->value) {
            return;
        }

        $store = $order->store()->firstOrFail();
        if ($this->rejectionReason($store, $order->delivery_date->toDateString(), $order->delivery_time, requireListedPeriod: false)) {
            throw ValidationException::withMessages([$errorField => self::UNAVAILABLE_MESSAGE]);
        }
    }

    private function ordersForDate(Store $store, string $date): Builder
    {
        $day = CarbonImmutable::parse($date);

        return Order::query()
            ->withoutGlobalScope(CityScope::class)
            ->withoutOfflineSales()
            ->where('store_id', $store->id)
            ->where('delivery_date', '>=', $day->toDateString())
            ->where('delivery_date', '<', $day->addDay()->toDateString())
            ->where('status', '!=', OrderStatus::CANCELLED->value);
    }
}
