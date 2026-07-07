<x-filament-panels::page>

    <style>
        .sr-filters { display: flex; flex-wrap: wrap; gap: 12px; align-items: end; }
        .sr-filter-group { display: flex; flex-direction: column; gap: 4px; }
        .sr-filter-group label { font-size: 13px; font-weight: 500; color: #6b7280; }
        .dark .sr-filter-group label { color: #9ca3af; }
        .sr-input {
            padding: 8px 12px; border: 1px solid #d1d5db; border-radius: 8px;
            font-size: 14px; background: #fff; color: #111;
        }
        .dark .sr-input { background: #1f2937; border-color: #4b5563; color: #f3f4f6; }
        .sr-chart-container { position: relative; width: 100%; }
        .sr-charts-row { display: grid; grid-template-columns: 1fr 1fr; gap: 16px; }
        .sr-apply-btn {
            padding: 8px 20px; font-size: 14px; font-weight: 500; border-radius: 8px;
            background: #d97706; color: #fff; border: none; cursor: pointer;
            transition: background 0.2s; white-space: nowrap;
        }
        .sr-apply-btn:hover { background: #b45309; }
        .sr-apply-btn:disabled { opacity: 0.6; cursor: wait; }
        @media (max-width: 768px) { .sr-charts-row { grid-template-columns: 1fr; } }

        /* Таблица */
        .sr-table-wrap { overflow-x: auto; -webkit-overflow-scrolling: touch; }
        .sr-table {
            width: 100%; border-collapse: collapse; font-size: 13px; white-space: nowrap;
        }
        .sr-table th, .sr-table td {
            padding: 6px 10px; border: 1px solid #e5e7eb; text-align: center;
        }
        .dark .sr-table th, .dark .sr-table td { border-color: #374151; }
        .sr-table thead th {
            background: #f3f4f6; color: #374151; font-weight: 600; position: sticky; top: 0; z-index: 1;
        }
        .dark .sr-table thead th { background: #1f2937; color: #d1d5db; }
        .sr-table .sr-store-name {
            text-align: left; font-weight: 500; position: sticky; left: 0;
            background: #fff; z-index: 2; min-width: 180px;
        }
        .dark .sr-table .sr-store-name { background: #111827; }
        .sr-table thead .sr-store-name { z-index: 3; }
        .sr-table .sr-cell-cnt { font-weight: 600; color: #1f2937; }
        .dark .sr-table .sr-cell-cnt { color: #f3f4f6; }
        .sr-table .sr-cell-sum { font-size: 11px; color: #6b7280; }
        .dark .sr-table .sr-cell-sum { color: #9ca3af; }
        .sr-table tfoot td {
            background: #f9fafb; font-weight: 600; color: #111827;
        }
        .dark .sr-table tfoot td { background: #1f2937; color: #f3f4f6; }
        .sr-table tfoot .sr-store-name { background: #f9fafb; }
        .dark .sr-table tfoot .sr-store-name { background: #1f2937; }
    </style>

    {{-- Фильтры --}}
    <x-filament::section>
        <x-slot name="heading">Фильтры</x-slot>
        <div class="sr-filters">
            <div class="sr-filter-group">
                <label>Дата от</label>
                <input type="date" wire:model="dateFrom" class="sr-input" />
            </div>
            <div class="sr-filter-group">
                <label>Дата до</label>
                <input type="date" wire:model="dateTo" class="sr-input" />
            </div>
            @if($this->isSuperAdmin())
                <div class="sr-filter-group">
                    <label>Город</label>
                    <select wire:model="selectedCityId" class="sr-input">
                        <option value="">Все города</option>
                        @foreach($this->getCities() as $id => $name)
                            <option value="{{ $id }}">{{ $name }}</option>
                        @endforeach
                    </select>
                </div>
            @endif
            <div class="sr-filter-group" style="justify-content: end;">
                <label style="display: flex; align-items: center; gap: 6px; cursor: pointer; user-select: none;">
                    <input type="checkbox" wire:model="onlyYandexDirect" style="width:16px; height:16px; accent-color:#d97706;" />
                    Только из Я.&nbsp;Директа
                </label>
            </div>
            <div class="sr-filter-group">
                <label>&nbsp;</label>
                <button wire:click="applyFilters" wire:loading.attr="disabled" class="sr-apply-btn">
                    <span wire:loading.remove wire:target="applyFilters">Применить</span>
                    <span wire:loading wire:target="applyFilters">Загрузка...</span>
                </button>
            </div>
        </div>
    </x-filament::section>

    {{-- График 1: Выручка --}}
    <x-filament::section>
        <x-slot name="heading">Выручка по дням</x-slot>
        <x-slot name="description">Сумма заказов (без новых и отменённых) по всем магазинам</x-slot>
        <div class="sr-chart-container">
            <canvas id="revenueChart" height="100"></canvas>
        </div>
    </x-filament::section>

    {{-- График 2: Продажи --}}
    <x-filament::section>
        <x-slot name="heading">Продажи по дням</x-slot>
        <x-slot name="description">Сумма заказов (без новых и отменённых) по каждому магазину</x-slot>
        <div class="sr-chart-container">
            <canvas id="salesChart" height="100"></canvas>
        </div>
    </x-filament::section>

    {{-- График 2 и 3 в ряд --}}
    <div class="sr-charts-row">
        <x-filament::section>
            <x-slot name="heading">Продажи по дням недели</x-slot>
            <div class="sr-chart-container">
                <canvas id="weekdayChart" height="120"></canvas>
            </div>
        </x-filament::section>

        <x-filament::section>
            <x-slot name="heading">Продажи по времени суток</x-slot>
            <div class="sr-chart-container">
                <canvas id="hourlyChart" height="120"></canvas>
            </div>
        </x-filament::section>
    </div>

    {{-- Таблица продаж --}}
    @php $table = $this->getTableData(); @endphp
    <x-filament::section>
        <x-slot name="heading">Детализация по магазинам</x-slot>
        <div class="sr-table-wrap">
            <table class="sr-table">
                <thead>
                    <tr>
                        <th class="sr-store-name">Магазин</th>
                        @foreach($table['dateLabels'] as $label)
                            <th>{{ $label }}</th>
                        @endforeach
                        <th>Итого</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($table['stores'] as $store)
                        <tr>
                            <td class="sr-store-name">{{ $store['name'] }}</td>
                            @foreach($store['days'] as $day)
                                <td>
                                    @if($day['cnt'] > 0)
                                        <div class="sr-cell-cnt">{{ $day['cnt'] }}</div>
                                        <div class="sr-cell-sum">{{ number_format($day['sum'], 0, ',', ' ') }} ₽</div>
                                    @else
                                        <span style="color:#d1d5db;">—</span>
                                    @endif
                                </td>
                            @endforeach
                            <td>
                                <div class="sr-cell-cnt">{{ $store['totalCnt'] }}</div>
                                <div class="sr-cell-sum">{{ number_format($store['totalSum'], 0, ',', ' ') }} ₽</div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ count($table['dateLabels']) + 2 }}" style="text-align:center; padding:20px; color:#9ca3af;">
                                Нет данных за выбранный период
                            </td>
                        </tr>
                    @endforelse
                </tbody>
                @if(count($table['stores']) > 0)
                <tfoot>
                    <tr>
                        <td class="sr-store-name">Итого</td>
                        @foreach($table['summaryDays'] as $day)
                            <td>
                                <div class="sr-cell-cnt">{{ $day['cnt'] }}</div>
                                <div class="sr-cell-sum">{{ number_format($day['sum'], 0, ',', ' ') }} ₽</div>
                            </td>
                        @endforeach
                        <td>
                            <div class="sr-cell-cnt">{{ $table['grandCnt'] }}</div>
                            <div class="sr-cell-sum">{{ number_format($table['grandSum'], 0, ',', ' ') }} ₽</div>
                        </td>
                    </tr>
                </tfoot>
                @endif
            </table>
        </div>
    </x-filament::section>

    @assets
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.5.1/dist/chart.umd.min.js"></script>
    @endassets

    @script
    <script>
        let revenueChart, salesChart, weekdayChart, hourlyChart;

        function isDark() {
            return document.documentElement.classList.contains('dark');
        }

        function chartColors() {
            const g = isDark() ? 'rgba(255,255,255,0.1)' : 'rgba(0,0,0,0.1)';
            const t = isDark() ? '#9ca3af' : '#6b7280';
            return { gridColor: g, textColor: t };
        }

        function renderChartsFromData(charts) {
            const { gridColor, textColor } = chartColors();

            if (revenueChart) revenueChart.destroy();
            const rc = document.getElementById('revenueChart');
            if (rc) {
                revenueChart = new Chart(rc, {
                    type: 'line', data: charts.revenue,
                    options: {
                        responsive: true, maintainAspectRatio: true,
                        interaction: { mode: 'index', intersect: false },
                        plugins: { legend: { labels: { color: textColor, font: { size: 12 } } } },
                        scales: {
                            x: { grid: { color: gridColor }, ticks: { color: textColor, font: { size: 11 } } },
                            y: { grid: { color: gridColor }, ticks: { color: textColor, font: { size: 11 } }, beginAtZero: true }
                        }
                    }
                });
            }

            if (salesChart) salesChart.destroy();
            const sc = document.getElementById('salesChart');
            if (sc) {
                salesChart = new Chart(sc, {
                    type: 'line', data: charts.sales,
                    options: {
                        responsive: true, maintainAspectRatio: true,
                        interaction: { mode: 'index', intersect: false },
                        plugins: { legend: { labels: { color: textColor, font: { size: 12 } } } },
                        scales: {
                            x: { grid: { color: gridColor }, ticks: { color: textColor, font: { size: 11 } } },
                            y: { grid: { color: gridColor }, ticks: { color: textColor, font: { size: 11 } }, beginAtZero: true }
                        }
                    }
                });
            }

            if (weekdayChart) weekdayChart.destroy();
            const wc = document.getElementById('weekdayChart');
            if (wc) {
                weekdayChart = new Chart(wc, {
                    type: 'bar', data: charts.weekday,
                    options: {
                        responsive: true, maintainAspectRatio: true,
                        plugins: { legend: { display: false } },
                        scales: {
                            x: { grid: { display: false }, ticks: { color: textColor } },
                            y: { grid: { color: gridColor }, ticks: { color: textColor, precision: 0 }, beginAtZero: true }
                        }
                    }
                });
            }

            if (hourlyChart) hourlyChart.destroy();
            const hc = document.getElementById('hourlyChart');
            if (hc) {
                hourlyChart = new Chart(hc, {
                    type: 'bar', data: charts.hourly,
                    options: {
                        responsive: true, maintainAspectRatio: true,
                        plugins: { legend: { display: false } },
                        scales: {
                            x: { grid: { display: false }, ticks: { color: textColor } },
                            y: { grid: { color: gridColor }, ticks: { color: textColor, precision: 0 }, beginAtZero: true }
                        }
                    }
                });
            }
        }

        // Initial render — один $wire вызов для всех графиков
        $wire.getChartsData().then(charts => renderChartsFromData(charts));

        // При нажатии «Применить» — данные приходят в событии, без дополнительного запроса
        $wire.on('charts-updated', (event) => {
            renderChartsFromData(event.charts);
        });
    </script>
    @endscript

</x-filament-panels::page>
