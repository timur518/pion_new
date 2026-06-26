<x-filament-panels::page>

    <style>
        .sr-filters {
            display: flex;
            flex-wrap: wrap;
            gap: 12px;
            align-items: end;
        }
        .sr-filter-group {
            display: flex;
            flex-direction: column;
            gap: 4px;
        }
        .sr-filter-group label {
            font-size: 13px;
            font-weight: 500;
            color: #6b7280;
        }
        .dark .sr-filter-group label {
            color: #9ca3af;
        }
        .sr-input {
            padding: 8px 12px;
            border: 1px solid #d1d5db;
            border-radius: 8px;
            font-size: 14px;
            background: #fff;
            color: #111;
        }
        .dark .sr-input {
            background: #1f2937;
            border-color: #4b5563;
            color: #f3f4f6;
        }
        .sr-chart-container {
            position: relative;
            width: 100%;
        }
        .sr-charts-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 16px;
        }
        @media (max-width: 768px) {
            .sr-charts-row {
                grid-template-columns: 1fr;
            }
        }
    </style>

    {{-- Фильтры --}}
    <x-filament::section>
        <x-slot name="heading">Фильтры</x-slot>
        <div class="sr-filters">
            <div class="sr-filter-group">
                <label>Дата от</label>
                <input type="date" wire:model.live.debounce.500ms="dateFrom" class="sr-input" />
            </div>
            <div class="sr-filter-group">
                <label>Дата до</label>
                <input type="date" wire:model.live.debounce.500ms="dateTo" class="sr-input" />
            </div>
            @if($this->isSuperAdmin())
                <div class="sr-filter-group">
                    <label>Город</label>
                    <select wire:model.live="selectedCityId" class="sr-input">
                        <option value="">Все города</option>
                        @foreach($this->getCities() as $id => $name)
                            <option value="{{ $id }}">{{ $name }}</option>
                        @endforeach
                    </select>
                </div>
            @endif
        </div>
    </x-filament::section>

    {{-- График 1: Продажи --}}
    <x-filament::section>
        <x-slot name="heading">📈 Продажи по дням</x-slot>
        <x-slot name="description">Сумма заказов (без новых и отменённых) по каждому магазину</x-slot>
        <div class="sr-chart-container">
            <canvas id="salesChart" height="100"></canvas>
        </div>
    </x-filament::section>

    {{-- График 2 и 3 в ряд --}}
    <div class="sr-charts-row">
        <x-filament::section>
            <x-slot name="heading">📊 Продажи по дням недели</x-slot>
            <div class="sr-chart-container">
                <canvas id="weekdayChart" height="120"></canvas>
            </div>
        </x-filament::section>

        <x-filament::section>
            <x-slot name="heading">🕐 Продажи по времени суток</x-slot>
            <div class="sr-chart-container">
                <canvas id="hourlyChart" height="120"></canvas>
            </div>
        </x-filament::section>
    </div>

    @assets
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.5.1/dist/chart.umd.min.js"></script>
    @endassets

    @script
    <script>
        let salesChart, weekdayChart, hourlyChart;

        function isDark() {
            return document.documentElement.classList.contains('dark');
        }

        function chartColors() {
            const gridColor = isDark() ? 'rgba(255,255,255,0.1)' : 'rgba(0,0,0,0.1)';
            const textColor = isDark() ? '#9ca3af' : '#6b7280';
            return { gridColor, textColor };
        }

        async function renderCharts() {
            const { gridColor, textColor } = chartColors();

            const [salesData, weekdayData, hourlyData] = await Promise.all([
                $wire.getSalesChartData(),
                $wire.getWeekdayChartData(),
                $wire.getHourlyChartData(),
            ]);

            // Chart 1: Sales line chart
            if (salesChart) salesChart.destroy();
            const salesCanvas = document.getElementById('salesChart');
            if (salesCanvas) {
                salesChart = new Chart(salesCanvas, {
                    type: 'line',
                    data: salesData,
                    options: {
                        responsive: true,
                        maintainAspectRatio: true,
                        interaction: { mode: 'index', intersect: false },
                        plugins: { legend: { labels: { color: textColor, font: { size: 12 } } } },
                        scales: {
                            x: { grid: { color: gridColor }, ticks: { color: textColor, font: { size: 11 } } },
                            y: { grid: { color: gridColor }, ticks: { color: textColor, font: { size: 11 } }, beginAtZero: true }
                        }
                    }
                });
            }

            // Chart 2: Weekday bar chart
            if (weekdayChart) weekdayChart.destroy();
            const weekdayCanvas = document.getElementById('weekdayChart');
            if (weekdayCanvas) {
                weekdayChart = new Chart(weekdayCanvas, {
                    type: 'bar',
                    data: weekdayData,
                    options: {
                        responsive: true,
                        maintainAspectRatio: true,
                        plugins: { legend: { display: false } },
                        scales: {
                            x: { grid: { display: false }, ticks: { color: textColor } },
                            y: { grid: { color: gridColor }, ticks: { color: textColor, precision: 0 }, beginAtZero: true }
                        }
                    }
                });
            }

            // Chart 3: Hourly bar chart
            if (hourlyChart) hourlyChart.destroy();
            const hourlyCanvas = document.getElementById('hourlyChart');
            if (hourlyCanvas) {
                hourlyChart = new Chart(hourlyCanvas, {
                    type: 'bar',
                    data: hourlyData,
                    options: {
                        responsive: true,
                        maintainAspectRatio: true,
                        plugins: { legend: { display: false } },
                        scales: {
                            x: { grid: { display: false }, ticks: { color: textColor } },
                            y: { grid: { color: gridColor }, ticks: { color: textColor, precision: 0 }, beginAtZero: true }
                        }
                    }
                });
            }
        }

        // Initial render
        renderCharts();

        // Re-render on Livewire update (filter change)
        Livewire.hook('morph.updated', () => {
            renderCharts();
        });
    </script>
    @endscript

</x-filament-panels::page>
