@php
    $palette  = ['#ef4444','#3b82f6','#10b981','#f59e0b','#8b5cf6','#ec4899','#06b6d4'];
    $zones    = $store->deliveryZones()->whereNotNull('polygon_coordinates')->orderBy('sort_order')->get();
    $lat      = $store->latitude  ? (float) $store->latitude  : null;
    $lng      = $store->longitude ? (float) $store->longitude : null;

    if (!$lat && $zones->isNotEmpty()) {
        $first = $zones->first()->polygon_coordinates;
        if (is_array($first) && count($first) > 0) {
            $lat = (float) $first[0][0];
            $lng = (float) $first[0][1];
        }
    }

    $lat    = $lat ?? 55.7522;
    $lng    = $lng ?? 37.6156;
    $mapId  = 'yz-map-' . $store->id;

    $zonesData = $zones->values()->map(function ($z, $i) use ($palette) {
        return [
            'name'   => $z->name,
            'coords' => $z->polygon_coordinates,
            'cost'   => (float) $z->delivery_cost,
            'color'  => $palette[$i % count($palette)],
        ];
    })->all();
@endphp

<div style="padding:0 0 12px;">

    {{-- Легенда зон --}}
    @if($zones->isNotEmpty())
        <div style="display:flex;flex-wrap:wrap;gap:8px;margin-bottom:12px;">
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

    {{--
        ВАЖНО: Яндекс Карты 2.1 читают DOM-дерево вверх для расчёта viewport.
        overflow:hidden на любом предке ломает o.calculate → используем clip-path.
    --}}
    <div id="{{ $mapId }}"
         style="width:100%;height:480px;clip-path:inset(0 round 8px);">
    </div>

</div>

@script
<script>
(function () {
    var cfg = {
        id:      @json($mapId),
        lat:     @json($lat),
        lng:     @json($lng),
        address: @json($store->address ?? ''),
        apiKey:  @json(env('VITE_YANDEX_MAPS_API_KEY')),
        zones:   @json($zonesData),
    };

    function addGeoObjects(map, Y) {
        cfg.zones.forEach(function (zone) {
            if (!zone.coords || zone.coords.length < 3) return;

            var coords = zone.coords.filter(function (p) {
                return Array.isArray(p) && p.length >= 2
                    && !isNaN(p[0]) && !isNaN(p[1]);
            });
            if (coords.length < 3) return;

            map.geoObjects.add(new Y.Polygon(
                [coords],
                {
                    hintContent:    zone.name,
                    balloonContent: zone.name + (zone.cost > 0
                        ? ' — ' + zone.cost.toLocaleString('ru-RU') + ' ₽'
                        : ' — Бесплатно'),
                },
                {
                    fillColor:    zone.color,
                    fillOpacity:  0.25,
                    strokeColor:  zone.color,
                    strokeWidth:  2,
                    strokeOpacity: 0.9,
                }
            ));
        });

        if (cfg.lat && cfg.lng) {
            map.geoObjects.add(new Y.Placemark(
                [cfg.lat, cfg.lng],
                { balloonContent: cfg.address },
                { preset: 'islands#redDotIconWithCaption', iconColor: '#ef4444' }
            ));
        }
    }

    function createMap(Y) {
        var el = document.getElementById(cfg.id);
        if (!el) return;

        var map = new Y.Map(el, {
            center:   [cfg.lat, cfg.lng],
            zoom:     12,
            controls: ['zoomControl', 'fullscreenControl'],
        });

        // Ждём первого события карты — в этот момент layout-менеджер гарантированно готов,
        // и geoObjects можно добавлять без риска "o.calculate is not a function".
        // actionend надёжнее boundschange: срабатывает только после завершения действия.
        map.action.events.once('end', function () {
            addGeoObjects(map, Y);
        });
    }

    function init() {
        if (window.ymaps) {
            window.ymaps.ready(function () { createMap(window.ymaps); });
        } else {
            var s = document.createElement('script');
            s.src = 'https://api-maps.yandex.ru/2.1/?apikey=' + cfg.apiKey + '&lang=ru_RU';
            s.onload = function () {
                window.ymaps.ready(function () { createMap(window.ymaps); });
            };
            document.head.appendChild(s);
        }
    }

    // Ждём завершения анимации открытия модала Filament (~300ms),
    // затем инициализируем карту.
    setTimeout(init, 350);
})();
</script>
@endscript

