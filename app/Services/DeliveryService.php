<?php

namespace App\Services;

use App\Models\DeliveryZone;
use App\Models\Store;
use Carbon\Carbon;

class DeliveryService
{
    /**
     * Рассчитать стоимость доставки по координатам адреса
     *
     * @param float $latitude Широта адреса доставки
     * @param float $longitude Долгота адреса доставки
     * @param int $storeId ID магазина
     * @param float $subtotal Сумма заказа (для проверки бесплатной доставки)
     * @param string|null $deliveryTime Выбранное время доставки (например, "10:00 - 14:00")
     * @param string|null $deliveryDate Дата доставки в любом поддерживаемом Carbon формате
     * @return array{success: bool, zone_id: int|null, zone_name: string|null, delivery_cost: float, is_free: bool, is_night_delivery: bool, min_free_delivery_amount: float|null, message: string|null}
     */
    public function calculateDeliveryCost(float $latitude, float $longitude, int $storeId, float $subtotal, ?string $deliveryTime = null, ?string $deliveryDate = null): array
    {
        // Получаем город выбранного магазина и ищем зону по всем магазинам города
        $store = Store::findOrFail($storeId);
        $zone = $this->findDeliveryZone($latitude, $longitude, (int) $store->city_id);

        // Если зона не найдена
        if (!$zone) {
            return [
                'success' => false,
                'zone_id' => null,
                'zone_name' => null,
                'delivery_cost' => 0,
                'is_free' => false,
                'is_night_delivery' => false,
                'min_free_delivery_amount' => null,
                'message' => 'К сожалению, доставка по указанному адресу недоступна',
            ];
        }

        // Проверяем, попадает ли время доставки в ночной период
        $isNightDelivery = $this->isNightDeliveryPeriod($store, $deliveryTime);
        $isFreeDeliveryBlocked = $this->isFreeDeliveryBlockedForDate($store, $deliveryDate);

        // Определяем стоимость доставки
        $isFree = false;
        $minFreeDeliveryAmount = $zone->min_free_delivery_amount ? (float) $zone->min_free_delivery_amount : null;

        if ($isNightDelivery || $isFreeDeliveryBlocked) {
            // В ночной период: используем ночной тариф (или обычный, если ночной не задан)
            $deliveryCost = $zone->night_delivery_cost !== null
                ? (float) $zone->night_delivery_cost
                : (float) $zone->delivery_cost;
            // Бесплатная доставка в ночной период и в даты блокировки не действует
        } else {
            // Дневной период: обычная логика
            $deliveryCost = (float) $zone->delivery_cost;

            if ($minFreeDeliveryAmount && $subtotal >= $minFreeDeliveryAmount) {
                $isFree = true;
                $deliveryCost = 0;
            }
        }

        // Формируем сообщение
        $message = null;
        if ($isFreeDeliveryBlocked) {
            $message = null;
        } elseif ($isNightDelivery) {
            $message = 'Ночной тариф — доставка платная';
        } elseif (!$isFree && $minFreeDeliveryAmount) {
            $remaining = $minFreeDeliveryAmount - $subtotal;
            if ($remaining > 0) {
                $message = sprintf('До бесплатной доставки не хватает %.2f ₽', $remaining);
            }
        }

        return [
            'success' => true,
            'zone_id' => $zone->id,
            'zone_name' => $zone->name,
            'delivery_cost' => round($deliveryCost, 2),
            'is_free' => $isFree,
            'is_night_delivery' => $isNightDelivery,
            'min_free_delivery_amount' => $minFreeDeliveryAmount,
            'message' => $message,
        ];
    }

    /**
     * Проверить, заблокирована ли бесплатная доставка на выбранную дату.
     */
    public function isFreeDeliveryBlockedForDate(Store $store, ?string $deliveryDate = null): bool
    {
        if (!$deliveryDate || empty($store->free_delivery_blocked_dates)) {
            return false;
        }

        $deliveryDateString = Carbon::parse($deliveryDate)->toDateString();

        foreach ($store->free_delivery_blocked_dates as $blockedDate) {
            $blockedDateValue = is_array($blockedDate)
                ? ($blockedDate['date'] ?? null)
                : $blockedDate;

            if (!$blockedDateValue) {
                continue;
            }

            if (Carbon::parse($blockedDateValue)->toDateString() === $deliveryDateString) {
                return true;
            }
        }

        return false;
    }

    /**
     * Проверить, попадает ли время доставки в ночной период магазина
     *
     * @param Store $store
     * @param string|null $deliveryTime Время доставки (например, "22:00 - 02:00" или "10:00 - 14:00"). Если не передано — дневной тариф.
     * @return bool
     */
    public function isNightDeliveryPeriod(Store $store, ?string $deliveryTime = null): bool
    {
        if (!$store->night_delivery_from || !$store->night_delivery_to) {
            return false;
        }

        // Если время доставки не выбрано — считаем дневной тариф
        if (!$deliveryTime) {
            return false;
        }

        // Извлекаем начальное время из диапазона "HH:MM - HH:MM"
        $timeParts = explode('-', $deliveryTime);
        $checkTimeStr = trim($timeParts[0]);

        if (!preg_match('/^\d{1,2}:\d{2}$/', $checkTimeStr)) {
            return false;
        }

        $checkTime = Carbon::createFromFormat('H:i', $checkTimeStr);
        $from = Carbon::parse($store->night_delivery_from);
        $to = Carbon::parse($store->night_delivery_to);

        // Ночной период через полночь (например, 22:00 — 08:00)
        if ($from->greaterThan($to)) {
            return $checkTime->greaterThanOrEqualTo($from) || $checkTime->lessThan($to);
        }

        // Обычный диапазон (например, 00:00 — 06:00)
        return $checkTime->greaterThanOrEqualTo($from) && $checkTime->lessThan($to);
    }

    /**
     * Найти зону доставки по координатам среди всех активных магазинов города
     *
     * @param float $latitude Широта
     * @param float $longitude Долгота
     * @param int $cityId ID города
     * @return DeliveryZone|null
     */
    public function findDeliveryZone(float $latitude, float $longitude, int $cityId): ?DeliveryZone
    {
        // Получаем ID всех активных магазинов города
        $storeIds = Store::where('city_id', $cityId)
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->pluck('id');

        if ($storeIds->isEmpty()) {
            return null;
        }

        // Получаем все зоны доставки этих магазинов
        $zones = DeliveryZone::whereIn('store_id', $storeIds)
            ->whereNotNull('polygon_coordinates')
            ->orderBy('sort_order')
            ->get();

        // Проверяем каждую зону
        foreach ($zones as $zone) {
            if ($this->isPointInPolygon($latitude, $longitude, $zone->polygon_coordinates)) {
                return $zone;
            }
        }

        return null;
    }

    /**
     * Проверить, находится ли точка внутри полигона (Ray Casting Algorithm)
     *
     * @param float $latitude Широта точки
     * @param float $longitude Долгота точки
     * @param array $polygon Массив координат полигона [[lat, lng], [lat, lng], ...]
     * @return bool
     */
    private function isPointInPolygon(float $latitude, float $longitude, array $polygon): bool
    {
        if (empty($polygon) || count($polygon) < 3) {
            return false;
        }

        $intersections = 0;
        $verticesCount = count($polygon);

        for ($i = 0; $i < $verticesCount; $i++) {
            $vertex1 = $polygon[$i];
            $vertex2 = $polygon[($i + 1) % $verticesCount];

            // Проверяем, что вершины имеют правильный формат
            if (!isset($vertex1[0], $vertex1[1], $vertex2[0], $vertex2[1])) {
                continue;
            }

            $lat1 = (float) $vertex1[0];
            $lng1 = (float) $vertex1[1];
            $lat2 = (float) $vertex2[0];
            $lng2 = (float) $vertex2[1];

            // Ray casting algorithm
            if ($longitude > min($lng1, $lng2)) {
                if ($longitude <= max($lng1, $lng2)) {
                    if ($latitude <= max($lat1, $lat2)) {
                        if ($lng1 != $lng2) {
                            $xinters = ($longitude - $lng1) * ($lat2 - $lat1) / ($lng2 - $lng1) + $lat1;
                            if ($lat1 == $lat2 || $latitude <= $xinters) {
                                $intersections++;
                            }
                        }
                    }
                }
            }
        }

        // Если количество пересечений нечетное, точка внутри полигона
        return ($intersections % 2) != 0;
    }
}
