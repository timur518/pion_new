@php
    $palette = ['#ef4444','#3b82f6','#10b981','#f59e0b','#8b5cf6','#ec4899','#06b6d4'];
    $zones = $store->deliveryZones()->whereNotNull('polygon_coordinates')->orderBy('sort_order')->get();
    $lat = $store->latitude ? (float) $store->latitude : null;
    $lng = $store->longitude ? (float) $store->longitude : null;

    // Если у магазина нет координат — берём центр первой зоны
    if (!$lat && $zones->isNotEmpty()) {
        $firstCoords = $zones->first()->polygon_coordinates;
        if (is_array($firstCoords) && count($firstCoords) > 0) {
            $lat = (float) $firstCoords[0][0];
            $lng = (float) $firstCoords[0][1];
        }
    }

    $lat = $lat ?? 55.7522;
    $lng = $lng ?? 37.6156;

    $mapId = 'yz-map-' . $store->id;

    $zonesData = $zones->values()->map(function ($z, $i) use ($palette) {
        return [
            'name'   => $z->name,
            'coords' => $z->polygon_coordinates,
            'cost'   => (float) $z->delivery_cost,
            'color'  => $palette[$i % count($palette)],
        ];
    })->values()->all();
@endphp

<div style="padding: 0 0 12px;">
    @if($zones->isEmpty())
        <div style="text-align:center; color:#6b7280; padding: 40px 0;">
            Зоны доставки не настроены
        </div>
    @else
        <div style="display:flex; flex-wrap:wrap; gap:8px; margin-bottom:12px;">
            @foreach($zones as $i => $zone)
                @php $color = $palette[$i % count($palette)]; @endphp
                <span style="display:inline-flex;align-items:center;gap:5px;background:#f3f4f6;border-radius:6px;padding:3px 10px;font-size:13px;">
                    <span style="display:inline-block;width:10px;height:10px;border-radius:2px;background:{{ $color }};"></span>
                    {{ $zone->name }}
                    @if($zone->delivery_cost > 0)
                        — {{ number_format($zone->delivery_cost, 0, '.', ' ') }} ₽
                    @else
                        — Бесплатно
                    @endif
                </span>
            @endforeach
        </div>
    @endif

    {{-- Обёртка со скруглением. Сам div карты НЕ должен иметь border-radius/overflow:hidden --}}
    <div style="border-radius:8px;overflow:hidden;width:100%;height:480px;">
        <div
            x-data="storeZonesMap"
            x-init="run()"
            style="width:100%;height:100%;"
        ></div>
    </div>
</div>

@script
<script>
Alpine.data('storeZonesMap', () => ({
    apiKey:       @json(env('VITE_YANDEX_MAPS_API_KEY')),
    storeLat:     @json($lat),
    storeLng:     @json($lng),
    storeAddress: @json($store->address ?? ''),
    zonesData:    @json($zonesData),
    map: null,

    initMap(ymaps) {
        this.map = new ymaps.Map(this.$el, {
            center: [this.storeLat, this.storeLng],
            zoom: 12,
            controls: ['zoomControl', 'fullscreenControl'],
        });

        // Добавляем geoObjects только после первого boundschange —
        // это гарантирует, что внутренний layout-менеджер карты полностью готов.
        // Добавление объектов раньше вызывает "o.calculate is not a function".
        this.map.events.once('boundschange', () => {
            if (!this.map) return;
            this.addGeoObjects(ymaps);
        });
    },

    addGeoObjects(ymaps) {
        this.zonesData.forEach((zone) => {
            if (!zone.coords || zone.coords.length < 3) return;
            const coords = zone.coords.filter(
                p => Array.isArray(p) && p.length >= 2 && !isNaN(p[0]) && !isNaN(p[1])
            );
            if (coords.length < 3) return;
            let polygon = new ymaps.Polygon(
                [coords],
                {
                    hintContent: zone.name,
                    balloonContent: zone.name + (zone.cost > 0
                        ? ' — ' + zone.cost.toLocaleString('ru-RU') + ' ₽'
                        : ' — Бесплатно'),
                },
                {
                    fillColor: zone.color,
                    fillOpacity: 0.25,
                    strokeColor: zone.color,
                    strokeWidth: 2,
                    strokeOpacity: 0.9,
                }
            );
            this.map.geoObjects.add(polygon);
        });

        if (this.storeLat && this.storeLng) {
            let pm = new ymaps.Placemark(
                [this.storeLat, this.storeLng],
                { balloonContent: this.storeAddress },
                { preset: 'islands#redDotIconWithCaption', iconColor: '#ef4444' }
            );
            this.map.geoObjects.add(pm);
        }
    },

    run() {
        if (window.ymaps) {
            window.ymaps.ready(() => this.initMap(window.ymaps));
        } else {
            let s = document.createElement('script');
            s.src = 'https://api-maps.yandex.ru/2.1/?apikey=' + this.apiKey + '&lang=ru_RU';
            s.onload = () => window.ymaps.ready(() => this.initMap(window.ymaps));
            document.head.appendChild(s);
        }
    },

    destroy() {
        if (this.map) { this.map.destroy(); this.map = null; }
    },
}));
</script>
@endscript

