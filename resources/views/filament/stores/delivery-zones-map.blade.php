@php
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
@endphp

<div style="padding: 0 0 12px;">
    @if($zones->isEmpty())
        <div style="text-align:center; color:#6b7280; padding: 40px 0;">
            Зоны доставки не настроены
        </div>
    @else
        <div style="display:flex; flex-wrap:wrap; gap:8px; margin-bottom:12px;">
            @foreach($zones as $i => $zone)
                @php
                    $palette = ['#ef4444','#3b82f6','#10b981','#f59e0b','#8b5cf6','#ec4899','#06b6d4'];
                    $color = $palette[$i % count($palette)];
                @endphp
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

    <div id="{{ $mapId }}" style="width:100%;height:480px;border-radius:8px;overflow:hidden;"></div>
</div>

<script>
(function () {
    var mapId = @json($mapId);
    var storeLat = {{ $lat }};
    var storeLng = {{ $lng }};
    var storeAddress = @json($store->address ?? '');
    var apiKey = @json(env('VITE_YANDEX_MAPS_API_KEY'));

    var zonesData = @json($zones->map(function ($z, $i) use ($palette) {
        $palette = ['#ef4444','#3b82f6','#10b981','#f59e0b','#8b5cf6','#ec4899','#06b6d4'];
        return [
            'name'   => $z->name,
            'coords' => $z->polygon_coordinates,
            'cost'   => (float) $z->delivery_cost,
            'color'  => $palette[$i % count($palette)],
        ];
    }));

    function initMap(ymaps) {
        var container = document.getElementById(mapId);
        if (!container) return;

        var map = new ymaps.Map(container, {
            center: [storeLat, storeLng],
            zoom: 12,
            controls: ['zoomControl', 'fullscreenControl'],
        });

        // Рисуем полигоны зон
        zonesData.forEach(function (zone) {
            if (!zone.coords || zone.coords.length < 3) return;

            var polygon = new ymaps.Polygon(
                [zone.coords],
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
            map.geoObjects.add(polygon);
        });

        // Маркер магазина
        if (storeLat && storeLng) {
            var placemark = new ymaps.Placemark(
                [storeLat, storeLng],
                { balloonContent: storeAddress },
                { preset: 'islands#redDotIconWithCaption', iconColor: '#ef4444' }
            );
            map.geoObjects.add(placemark);
        }
    }

    function load() {
        if (window.ymaps && window.ymaps.Map) {
            window.ymaps.ready(function () { initMap(window.ymaps); });
        } else if (window.ymaps) {
            window.ymaps.ready(function () { initMap(window.ymaps); });
        } else {
            var s = document.createElement('script');
            s.src = 'https://api-maps.yandex.ru/2.1/?apikey=' + apiKey + '&lang=ru_RU';
            s.onload = function () { window.ymaps.ready(function () { initMap(window.ymaps); }); };
            document.head.appendChild(s);
        }
    }

    // Ждём появления контейнера (Filament открывает модал с анимацией)
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', load);
    } else {
        setTimeout(load, 100);
    }
})();
</script>

