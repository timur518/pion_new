<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Store;
use App\Services\DeliveryPeriodAvailability;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Collection;

class StoreController extends Controller
{
    /**
     * Получить список активных магазинов
     *
     * Query параметры:
     * - city_id (integer, optional): фильтр по городу
     *
     * @return JsonResponse
     */
    public function index(): JsonResponse
    {
        $query = Store::query()
            ->with('city:id,name')
            ->where('is_active', true);

        // Фильтр по городу
        if (request()->has('city_id')) {
            $query->where('city_id', request()->integer('city_id'));
        }

        $stores = $query
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get([
                'id',
                'city_id',
                'address',
                'phone',
                'email',
                'latitude',
                'longitude',
                'yandex_maps_url',
                'yandex_maps_code',
                'working_hours',
                'orders_blocked',
                'pickup_disabled',
                'yandex_metrika_counter_id',
                'whatsapp_url',
                'telegram_chat_url',
                'telegram_channel_url',
                'max_chat_url',
                'max_group_url',
                'instagram_url',
                'vk_url',
                'sort_order',
                'marquee_active',
                'marquee_text',
                'marquee_link',
            ]);

        return response()->json([
            'success' => true,
            'data' => $stores->map(function ($store) {
                return [
                    'id' => $store->id,
                    'city' => [
                        'id' => $store->city->id,
                        'name' => $store->city->name,
                    ],
                    'address' => $store->address,
                    'phone' => $store->phone,
                    'email' => $store->email,
                    'latitude' => $store->latitude,
                    'longitude' => $store->longitude,
                    'yandex_maps_url' => $store->yandex_maps_url,
                    'yandex_maps_code' => $store->yandex_maps_code,
                    'working_hours' => $store->working_hours,
                    'pickup_disabled' => (bool) $store->pickup_disabled,
                    'yandex_metrika_counter_id' => $store->yandex_metrika_counter_id,
                    'orders_blocked' => $store->orders_blocked,
                    'social_links' => [
                        'whatsapp' => $store->whatsapp_url,
                        'telegram_chat' => $store->telegram_chat_url,
                        'telegram_channel' => $store->telegram_channel_url,
                        'max_chat' => $store->max_chat_url,
                        'max_group' => $store->max_group_url,
                        'instagram' => $store->instagram_url,
                        'vk' => $store->vk_url,
                    ],
                    'sort_order' => $store->sort_order,
                    'marquee_active' => (bool) $store->marquee_active,
                    'marquee_text' => $store->marquee_text,
                    'marquee_link' => $store->marquee_link,
                ];
            }),
        ]);
    }

    /**
     * Получить подробную информацию о магазине
     *
     * @param int $id
     * @return JsonResponse
     */
    public function show(int $id): JsonResponse
    {
        $store = Store::query()
            ->with([
                'city:id,name',
                'deliveryPeriods:id,store_id,time_range,sort_order',
                'deliveryZones:id,store_id,name,polygon_coordinates,delivery_cost,min_free_delivery_amount,sort_order',
            ])
            ->where('is_active', true)
            ->findOrFail($id);

        return response()->json([
            'success' => true,
            'data' => [
                'id' => $store->id,
                'city' => [
                    'id' => $store->city->id,
                    'name' => $store->city->name,
                ],
                'address' => $store->address,
                'phone' => $store->phone,
                'email' => $store->email,
                'latitude' => $store->latitude,
                'longitude' => $store->longitude,
                'yandex_maps_url' => $store->yandex_maps_url,
                'yandex_maps_code' => $store->yandex_maps_code,
                'working_hours' => $store->working_hours,
                'pickup_disabled' => (bool) $store->pickup_disabled,
                'yandex_metrika_counter_id' => $store->yandex_metrika_counter_id,
                'social_links' => [
                    'whatsapp' => $store->whatsapp_url,
                    'telegram_chat' => $store->telegram_chat_url,
                    'telegram_channel' => $store->telegram_channel_url,
                    'telegram_chat_id' => $store->telegram_chat_id,
                    'max_chat' => $store->max_chat_url,
                    'max_group' => $store->max_group_url,
                    'instagram' => $store->instagram_url,
                    'vk' => $store->vk_url,
                ],
                'legal_info' => [
                    'legal_name' => $store->legal_name,
                    'inn' => $store->inn,
                    'ogrn' => $store->ogrn,
                    'legal_address' => $store->legal_address,
                ],
                'payment_settings' => [
                    'orders_blocked' => $store->orders_blocked,
                    'payment_on_delivery' => $store->payment_on_delivery,
                    'payment_online' => $store->payment_online,
                    'yandex_pay_enabled' => (bool) $store->yandex_pay_enabled,
                    'yandex_pay_min_amount' => $store->yandex_pay_min_amount !== null ? (float) $store->yandex_pay_min_amount : null,
                ],
                'delivery_periods' => $store->deliveryPeriods->map(function ($period) {
                    return [
                        'id' => $period->id,
                        'time_range' => $period->time_range,
                        'sort_order' => $period->sort_order,
                    ];
                }),
                'delivery_zones' => $store->deliveryZones->map(function ($zone) {
                    return [
                        'id' => $zone->id,
                        'name' => $zone->name,
                        'polygon_coordinates' => $zone->polygon_coordinates,
                        'delivery_cost' => $zone->delivery_cost,
                        'min_free_delivery_amount' => $zone->min_free_delivery_amount,
                        'sort_order' => $zone->sort_order,
                    ];
                }),
            ],
        ]);
    }

    /**
     * Получить периоды доставки магазина
     *
     * Query параметры:
     * - date (string, optional): дата доставки в формате Y-m-d.
     *   Если дата совпадает с сегодняшним днём, периоды с уже прошедшим
     *   начальным временем будут исключены из ответа.
     *
     * @param int $id
     * @return JsonResponse
     */
    public function deliveryPeriods(int $id, DeliveryPeriodAvailability $availability): JsonResponse
    {
        $store = Store::query()
            ->where('is_active', true)
            ->findOrFail($id);

        $deliveryPeriods = $store->deliveryPeriods()
            ->orderBy('sort_order')
            ->get(['id', 'store_id', 'time_range', 'sort_order', 'order_limit']);

        // Если запрошена доставка на сегодня — убираем периоды, которые стартуют слишком рано
        $date = request()->input('date');
        if ($date && $date === now()->toDateString()) {
            $minimumLeadMinutes = (int) ($store->min_delivery_time_minutes ?? 0);
            $threshold = now()->addMinutes($minimumLeadMinutes);
            $deliveryPeriods = $this->filterDeliveryPeriodsByThreshold($deliveryPeriods, $threshold, $date);
        }

        if (is_string($date) && !validator(['date' => $date], ['date' => 'date_format:Y-m-d'])->fails()) {
            $deliveryPeriods = $availability->availablePeriods($store, $date, $deliveryPeriods);
        }

        return response()->json([
            'success' => true,
            'data' => $deliveryPeriods->values()->map(function ($period) {
                return [
                    'id' => $period->id,
                    'time_range' => $period->time_range,
                    'sort_order' => $period->sort_order,
                ];
            }),
        ]);
    }

    /**
     * Получить зоны доставки магазина
     *
     * @param int $id
     * @return JsonResponse
     */
    public function deliveryZones(int $id): JsonResponse
    {
        $store = Store::query()
            ->where('is_active', true)
            ->findOrFail($id);

        $deliveryZones = $store->deliveryZones()
            ->orderBy('sort_order')
            ->get(['id', 'store_id', 'name', 'polygon_coordinates', 'delivery_cost', 'min_free_delivery_amount', 'sort_order']);

        return response()->json([
            'success' => true,
            'data' => $deliveryZones->map(function ($zone) {
                return [
                    'id' => $zone->id,
                    'name' => $zone->name,
                    'polygon_coordinates' => $zone->polygon_coordinates,
                    'delivery_cost' => $zone->delivery_cost,
                    'min_free_delivery_amount' => $zone->min_free_delivery_amount,
                    'sort_order' => $zone->sort_order,
                ];
            }),
        ]);
    }

    /**
     * Отфильтровать периоды доставки, которые начинаются не раньше заданного порога.
     *
     * @param Collection<int, object> $deliveryPeriods
     */
    protected function filterDeliveryPeriodsByThreshold(Collection $deliveryPeriods, Carbon $threshold, string $deliveryDate): Collection
    {
        return $deliveryPeriods->filter(function ($period) use ($threshold, $deliveryDate) {
            $startTime = trim(explode('-', $period->time_range)[0]);

            if (!preg_match('/^\d{1,2}:\d{2}$/', $startTime)) {
                return false;
            }

            $periodStart = Carbon::createFromFormat('Y-m-d H:i', $deliveryDate . ' ' . $startTime);

            return $periodStart->greaterThanOrEqualTo($threshold);
        });
    }
}
