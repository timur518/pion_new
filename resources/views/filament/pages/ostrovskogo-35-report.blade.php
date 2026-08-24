<x-filament-panels::page>
    <style>
        .demo-header {
            display: flex;
            justify-content: space-between;
            gap: 16px;
            align-items: flex-start;
            flex-wrap: wrap;
        }
        .demo-badge {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 6px 12px;
            border-radius: 999px;
            background: rgba(207, 0, 37, 0.08);
            color: #cf0025;
            font-size: 13px;
            font-weight: 600;
        }
        .dark .demo-badge {
            background: rgba(207, 0, 37, 0.16);
        }
        .demo-note {
            color: #6b7280;
            font-size: 14px;
        }
        .dark .demo-note {
            color: #9ca3af;
        }
        .demo-stats-grid {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 12px;
        }
        .demo-stat {
            border: 1px solid #e5e7eb;
            border-radius: 16px;
            padding: 16px;
            background: #fff;
            min-height: 100px;
        }
        .dark .demo-stat {
            background: #111827;
            border-color: #374151;
        }
        .demo-stat-label {
            font-size: 12px;
            text-transform: uppercase;
            letter-spacing: 0.04em;
            color: #6b7280;
            margin-bottom: 8px;
        }
        .demo-stat-value {
            font-size: 26px;
            font-weight: 700;
            line-height: 1.1;
            color: #111827;
        }
        .dark .demo-stat-value {
            color: #f9fafb;
        }
        .demo-stat-note {
            margin-top: 8px;
            font-size: 13px;
            color: #6b7280;
        }
        .dark .demo-stat-note {
            color: #9ca3af;
        }
        .demo-accent-rose { border-top: 3px solid #cf0025; }
        .demo-accent-blue { border-top: 3px solid #2563eb; }
        .demo-accent-amber { border-top: 3px solid #f59e0b; }
        .demo-accent-red { border-top: 3px solid #ef4444; }
        .demo-accent-pink { border-top: 3px solid #ec4899; }
        .demo-accent-indigo { border-top: 3px solid #6366f1; }
        .demo-accent-cyan { border-top: 3px solid #06b6d4; }
        .demo-accent-green { border-top: 3px solid #22c55e; }
        .demo-accent-yellow { border-top: 3px solid #eab308; }
        .demo-accent-emerald { border-top: 3px solid #10b981; }
        .demo-chart-wrap {
            position: relative;
            width: 100%;
        }
        .demo-row-two {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 16px;
        }
        .demo-table-wrap {
            overflow-x: auto;
            -webkit-overflow-scrolling: touch;
        }
        .demo-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 13px;
            white-space: nowrap;
        }
        .demo-table th,
        .demo-table td {
            padding: 10px 12px;
            border-bottom: 1px solid #e5e7eb;
        }
        .demo-table th {
            background: #f9fafb;
            color: #374151;
            font-weight: 600;
            text-align: left;
        }
        .dark .demo-table th {
            background: #1f2937;
            color: #d1d5db;
            border-bottom-color: #374151;
        }
        .dark .demo-table td {
            border-bottom-color: #374151;
            color: #e5e7eb;
        }
        .demo-table code {
            font-size: 12px;
            background: #f3f4f6;
            padding: 2px 6px;
            border-radius: 6px;
        }
        .dark .demo-table code {
            background: #374151;
            color: #fbbf24;
        }
        .demo-reason {
            font-weight: 600;
            color: #111827;
        }
        .dark .demo-reason {
            color: #f9fafb;
        }
        .demo-comment {
            color: #6b7280;
            font-size: 12px;
            margin-top: 4px;
        }
        .dark .demo-comment {
            color: #9ca3af;
        }
        @media (max-width: 1280px) {
            .demo-stats-grid {
                grid-template-columns: repeat(3, minmax(0, 1fr));
            }
        }
        @media (max-width: 1024px) {
            .demo-stats-grid,
            .demo-row-two {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
        }
        @media (max-width: 640px) {
            .demo-stats-grid,
            .demo-row-two {
                grid-template-columns: 1fr;
            }
        }
    </style>

    <x-filament::section>
        <div class="demo-header">
            <div>
                <div class="demo-badge">Демо-страница магазина</div>
                <h1 style="margin-top: 12px; font-size: 28px; font-weight: 700;">Островского 35</h1>
                <p class="demo-note">Пример отчета с моковыми данными: статистика, графики, источники продаж, возвраты и рейтинг.</p>
            </div>
        </div>
    </x-filament::section>

    <x-filament::section>
        <x-slot name="heading">0. Виджеты статистики</x-slot>
        <div class="demo-stats-grid">
            @foreach($metricCards as $card)
                <div class="demo-stat demo-accent-{{ $card['accent'] }}">
                    <div class="demo-stat-label">{{ $card['label'] }}</div>
                    <div class="demo-stat-value">{{ $card['value'] }}</div>
                    <div class="demo-stat-note">{{ $card['note'] }}</div>
                </div>
            @endforeach
        </div>
    </x-filament::section>

    <x-filament::section>
        <x-slot name="heading">1. Отчет по выручке</x-slot>
        <x-slot name="description">6 месяцев: выручка, онлайн, оффлайн, возвраты и отмены</x-slot>
        <div class="demo-chart-wrap">
            <canvas id="demo-revenue-chart" height="110"></canvas>
        </div>
    </x-filament::section>

    <x-filament::section>
        <x-slot name="heading">2. Отчет по источникам продаж</x-slot>
        <x-slot name="description">Таблица с UTM-метками в стиле отчета продаж</x-slot>
        <div class="demo-table-wrap">
            <table class="demo-table">
                <thead>
                    <tr>
                        <th>Источник</th>
                        <th>UTM Source</th>
                        <th>UTM Medium</th>
                        <th>UTM Campaign</th>
                        <th>UTM Content</th>
                        <th>UTM Term</th>
                        <th>Заказы</th>
                        <th>Выручка</th>
                        <th>Средний чек</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($salesSources as $row)
                        <tr>
                            <td>{{ $row['source'] }}</td>
                            <td><code>{{ $row['utm_source'] }}</code></td>
                            <td><code>{{ $row['utm_medium'] }}</code></td>
                            <td><code>{{ $row['utm_campaign'] }}</code></td>
                            <td><code>{{ $row['utm_content'] }}</code></td>
                            <td><code>{{ $row['utm_term'] ?? '—' }}</code></td>
                            <td>{{ number_format($row['orders'], 0, ',', ' ') }}</td>
                            <td>{{ number_format($row['revenue'], 0, ',', ' ') }} ₽</td>
                            <td>{{ number_format($row['avg_check'], 0, ',', ' ') }} ₽</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </x-filament::section>

    <div class="demo-row-two">
        <x-filament::section>
            <x-slot name="heading">3. Кол-во рекламных размещений</x-slot>
            <div class="demo-chart-wrap">
                <canvas id="demo-ads-placements-chart" height="150"></canvas>
            </div>
        </x-filament::section>

        <x-filament::section>
            <x-slot name="heading">3. Эффективность</x-slot>
            <div class="demo-chart-wrap">
                <canvas id="demo-ads-efficiency-chart" height="150"></canvas>
            </div>
        </x-filament::section>
    </div>

    <x-filament::section>
        <x-slot name="heading">4. Отчет по возвратам</x-slot>
        <x-slot name="description">Последние 5 возвратов</x-slot>
        <div class="demo-table-wrap">
            <table class="demo-table">
                <thead>
                    <tr>
                        <th>№ заказа</th>
                        <th>Сумма заказа</th>
                        <th>Причина возврата</th>
                        <th>Комментарий</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($returnsTable as $row)
                        <tr>
                            <td><code>{{ $row['order'] }}</code></td>
                            <td>{{ number_format($row['amount'], 0, ',', ' ') }} ₽</td>
                            <td class="demo-reason">{{ $row['reason'] }}</td>
                            <td>
                                <div class="demo-comment">{{ $row['comment'] }}</div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </x-filament::section>

    <div class="demo-row-two">
        <x-filament::section>
            <x-slot name="heading">5. Кол-во отзывов на Яндекс Картах</x-slot>
            <div class="demo-chart-wrap">
                <canvas id="demo-reviews-chart" height="150"></canvas>
            </div>
        </x-filament::section>

        <x-filament::section>
            <x-slot name="heading">5. Рейтинг организации на картах</x-slot>
            <div class="demo-chart-wrap">
                <canvas id="demo-rating-chart" height="150"></canvas>
            </div>
        </x-filament::section>
    </div>

    @assets
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.5.1/dist/chart.umd.min.js"></script>
    @endassets

    @script
    <script>
        (() => {
            const gridColor = document.documentElement.classList.contains('dark')
                ? 'rgba(255,255,255,0.08)'
                : 'rgba(0,0,0,0.08)';
            const textColor = document.documentElement.classList.contains('dark')
                ? '#cbd5e1'
                : '#6b7280';

            const charts = window.__ostrovskogo35Charts || {};
            window.__ostrovskogo35Charts = charts;

            const buildOptions = () => ({
                responsive: true,
                maintainAspectRatio: true,
                interaction: { mode: 'index', intersect: false },
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: {
                            color: textColor,
                            boxWidth: 12,
                            boxHeight: 12,
                            usePointStyle: true,
                        },
                    },
                    tooltip: {
                        backgroundColor: document.documentElement.classList.contains('dark') ? '#111827' : '#ffffff',
                        titleColor: document.documentElement.classList.contains('dark') ? '#f9fafb' : '#111827',
                        bodyColor: document.documentElement.classList.contains('dark') ? '#e5e7eb' : '#374151',
                        borderColor: gridColor,
                        borderWidth: 1,
                    },
                },
                scales: {
                    x: {
                        grid: { color: gridColor },
                        ticks: { color: textColor, maxRotation: 0, autoSkip: true },
                    },
                    y: {
                        grid: { color: gridColor },
                        ticks: { color: textColor },
                        beginAtZero: true,
                    },
                },
            });

            const mergeChartOptions = (baseOptions, extraOptions) => ({
                ...baseOptions,
                ...extraOptions,
                plugins: {
                    ...baseOptions.plugins,
                    ...extraOptions.plugins,
                    legend: {
                        ...baseOptions.plugins?.legend,
                        ...extraOptions.plugins?.legend,
                    },
                    tooltip: {
                        ...baseOptions.plugins?.tooltip,
                        ...extraOptions.plugins?.tooltip,
                    },
                },
                scales: {
                    ...baseOptions.scales,
                    ...extraOptions.scales,
                    x: {
                        ...baseOptions.scales?.x,
                        ...extraOptions.scales?.x,
                    },
                    y: {
                        ...baseOptions.scales?.y,
                        ...extraOptions.scales?.y,
                    },
                },
            });

            const mountChart = (key, id, type, data, options = {}) => {
                const canvas = document.getElementById(id);
                if (!canvas) {
                    return;
                }

                if (charts[key]) {
                    charts[key].destroy();
                }

                charts[key] = new Chart(canvas, {
                    type,
                    data,
                    options: mergeChartOptions(buildOptions(), options),
                });
            };

            mountChart('revenue', 'demo-revenue-chart', 'line', @json($revenueChart), {
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: {
                            color: textColor,
                            boxWidth: 12,
                            boxHeight: 12,
                            usePointStyle: true,
                        },
                    },
                },
            });

            mountChart('adsPlacements', 'demo-ads-placements-chart', 'bar', @json($adsPlacementsChart), {
                plugins: { legend: { display: false } },
                scales: {
                    x: { grid: { display: false }, ticks: { color: textColor } },
                    y: { grid: { color: gridColor }, ticks: { color: textColor }, beginAtZero: true },
                },
            });

            mountChart('adsEfficiency', 'demo-ads-efficiency-chart', 'line', @json($adsEfficiencyChart), {});

            mountChart('reviews', 'demo-reviews-chart', 'bar', @json($reviewsChart), {
                plugins: { legend: { display: false } },
                scales: {
                    x: { grid: { display: false }, ticks: { color: textColor } },
                    y: { grid: { color: gridColor }, ticks: { color: textColor }, beginAtZero: true },
                },
            });

            mountChart('rating', 'demo-rating-chart', 'line', @json($ratingChart), {
                scales: {
                    x: { grid: { display: false }, ticks: { color: textColor } },
                    y: {
                        grid: { color: gridColor },
                        ticks: { color: textColor, stepSize: 0.1 },
                        min: 4.2,
                        max: 5,
                    },
                },
            });
        })();
    </script>
    @endscript
</x-filament-panels::page>
