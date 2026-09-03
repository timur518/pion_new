<?php

namespace App\Filament\Pages;

use App\Enums\OrderStatus;
use App\Filament\Widgets\SalesReportStatsWidget;
use App\Models\City;
use App\Models\Order;
use App\Models\Store;
use App\Models\User;
use BezhanSalleh\FilamentShield\Traits\HasPageShield;
use Carbon\Carbon;
use Filament\Pages\Page;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class SalesReport extends Page
{
    use HasPageShield;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-chart-bar';
    protected static ?string $navigationLabel = 'Отчет продаж';
    protected static ?string $title = 'Отчет продаж';
    protected static ?int $navigationSort = 3;

    protected string $view = 'filament.pages.sales-report';

    protected function getFooterWidgets(): array
    {
        return [
            \App\Filament\Widgets\UtmStatsWidget::class,
            \App\Filament\Widgets\StoreStatsWidget::class,
            \App\Filament\Widgets\CancelledOrdersChartWidget::class,
        ];
    }

    protected function getHeaderWidgets(): array
    {
        return [
            SalesReportStatsWidget::class,
        ];
    }

    public function getHeaderWidgetsColumns(): int | array
    {
        return 1;
    }

    public function getFooterWidgetsColumns(): int | array
    {
        return 1;
    }

    public ?string $dateFrom = null;
    public ?string $dateTo = null;
    public ?int $selectedCityId = null;
    public bool $onlyYandexDirect = false;
    public array $filters = [];

    /** Кеш агрегированных данных в рамках одного запроса */
    protected ?Collection $cachedRawData = null;

    /** Кеш карты магазинов */
    protected ?Collection $cachedStoreMap = null;

    public function mount(): void
    {
        $user = Auth::user();

        $this->dateTo = Carbon::now()->format('Y-m-d');
        $this->dateFrom = Carbon::now()->subDays(30)->format('Y-m-d');

        if ($user instanceof User && $user->hasRole('city_admin') && $user->city_id) {
            $this->selectedCityId = $user->city_id;
        }

        $this->syncFilters();
    }

    public function isSuperAdmin(): bool
    {
        return Auth::user()?->hasRole('super_admin') ?? false;
    }

    public function getCities(): array
    {
        return City::where('is_active', true)
            ->orderBy('sort_order')
            ->pluck('name', 'id')
            ->toArray();
    }

    public function applyFilters(): void
    {
        $this->syncFilters();
        $this->cachedRawData = null;
        $this->cachedStoreMap = null;

        $raw = $this->fetchAggregatedData();
        $stores = $this->getStoreMap($raw);

        $this->dispatch('charts-updated', charts: [
            'revenue' => $this->buildRevenueChartData($raw),
            'sales' => $this->buildSalesChartData($raw, $stores),
            'weekday' => $this->buildWeekdayChartData($raw),
            'hourly' => $this->buildHourlyChartData($raw),
        ]);
    }

    protected function syncFilters(): void
    {
        $this->filters = [
            'dateFrom' => $this->dateFrom,
            'dateTo' => $this->dateTo,
            'selectedCityId' => $this->selectedCityId,
            'onlyYandexDirect' => $this->onlyYandexDirect,
        ];
    }

    /**
     * Вызывается из JS при первой загрузке страницы.
     * Один запрос — все три графика.
     */
    public function getChartsData(): array
    {
        $raw = $this->fetchAggregatedData();
        $stores = $this->getStoreMap($raw);

        return [
            'revenue' => $this->buildRevenueChartData($raw),
            'sales' => $this->buildSalesChartData($raw, $stores),
            'weekday' => $this->buildWeekdayChartData($raw),
            'hourly' => $this->buildHourlyChartData($raw),
        ];
    }

    /**
     * Вызывается из blade для рендера таблицы.
     */
    public function getTableData(): array
    {
        $raw = $this->fetchAggregatedData();
        $stores = $this->getStoreMap($raw);

        return $this->buildTableData($raw, $stores);
    }

    // ─── Единственный запрос к БД ───────────────────────────────────

    protected function fetchAggregatedData(): Collection
    {
        if ($this->cachedRawData !== null) {
            return $this->cachedRawData;
        }

        $driver = DB::getDriverName();
        $hourExpr = $driver === 'sqlite'
            ? "CAST(strftime('%H', created_at) AS INTEGER)"
            : 'HOUR(created_at)';
        $effectiveCityId = $this->getEffectiveCityId();

        $this->cachedRawData = Order::query()
            ->withoutGlobalScopes()
            ->whereNotIn('status', [
                OrderStatus::NEW->value,
                OrderStatus::CANCELLED->value,
            ])
            ->when($this->dateFrom, fn($q) => $q->whereDate('created_at', '>=', $this->dateFrom))
            ->when($this->dateTo, fn($q) => $q->whereDate('created_at', '<=', $this->dateTo))
            ->when($effectiveCityId, fn($q) => $q->where('city_id', $effectiveCityId))
            ->when($this->onlyYandexDirect, fn($q) => $q->where('utm_source', 'yandex'))
            ->select(
                'store_id',
                DB::raw('DATE(created_at) as date'),
                DB::raw("{$hourExpr} as hour"),
                DB::raw('COUNT(*) as cnt'),
                DB::raw('SUM(total) as total_sum')
            )
            ->groupBy('store_id', DB::raw('DATE(created_at)'), DB::raw($hourExpr))
            ->get();

        return $this->cachedRawData;
    }

    protected function getEffectiveCityId(): ?int
    {
        $user = Auth::user();

        if ($user instanceof User && $user->hasRole('city_admin') && $user->city_id) {
            return (int) $user->city_id;
        }

        return $this->selectedCityId;
    }

    protected function getStoreMap(Collection $raw): Collection
    {
        if ($this->cachedStoreMap !== null) {
            return $this->cachedStoreMap;
        }

        $storeIds = $raw->pluck('store_id')->unique()->filter()->values();

        $this->cachedStoreMap = Store::withoutGlobalScopes()
            ->whereIn('id', $storeIds)
            ->with('city')
            ->get()
            ->keyBy('id');

        return $this->cachedStoreMap;
    }

    protected function getDateRange(): array
    {
        $from = Carbon::parse($this->dateFrom);
        $to = Carbon::parse($this->dateTo);
        $dates = [];
        $labels = [];
        $current = $from->copy();

        while ($current->lte($to)) {
            $dates[] = $current->format('Y-m-d');
            $labels[] = $current->format('d.m');
            $current->addDay();
        }

        return [$dates, $labels];
    }

    protected function storeLabel(Collection $stores, $storeId): string
    {
        $store = $stores->get($storeId);

        return $store
            ? ($store->city?->name ?? '') . ' — ' . $store->address
            : "Магазин #{$storeId}";
    }

    // ─── Построение данных для графиков ─────────────────────────────

    protected function buildRevenueChartData(Collection $raw): array
    {
        [$dates, $labels] = $this->getDateRange();

        $byDate = $raw->groupBy('date')->map(fn($rows) => (float) $rows->sum('total_sum'));
        $data = [];

        foreach ($dates as $date) {
            $data[] = $byDate[$date] ?? 0;
        }

        return [
            'labels' => $labels,
            'datasets' => [[
                'label' => 'Выручка',
                'data' => $data,
                'borderColor' => '#d97706',
                'backgroundColor' => 'rgba(217, 119, 6, 0.15)',
                'tension' => 0.3,
                'fill' => true,
            ]],
        ];
    }

    protected function buildSalesChartData(Collection $raw, Collection $stores): array
    {
        [$dates, $labels] = $this->getDateRange();

        $byStoreDate = $raw->groupBy('store_id')->map(fn($rows) =>
            $rows->groupBy('date')->map(fn($hrs) => (float) $hrs->sum('total_sum'))
        );

        $colors = [
            '#f59e0b', '#3b82f6', '#10b981', '#ef4444', '#8b5cf6',
            '#ec4899', '#14b8a6', '#f97316', '#6366f1', '#84cc16',
        ];

        $datasets = [];
        $i = 0;

        foreach ($byStoreDate as $storeId => $dateSums) {
            $data = [];
            foreach ($dates as $date) {
                $data[] = $dateSums[$date] ?? 0;
            }

            $color = $colors[$i % count($colors)];
            $datasets[] = [
                'label' => $this->storeLabel($stores, $storeId),
                'data' => $data,
                'borderColor' => $color,
                'backgroundColor' => $color . '33',
                'tension' => 0.3,
                'fill' => false,
            ];
            $i++;
        }

        return ['labels' => $labels, 'datasets' => $datasets];
    }

    protected function buildWeekdayChartData(Collection $raw): array
    {
        // Группируем по дате, определяем день недели через Carbon
        $byDate = $raw->groupBy('date');
        $weekdays = array_fill(1, 7, 0); // 1=Пн ... 7=Вс

        foreach ($byDate as $date => $rows) {
            $dow = Carbon::parse($date)->dayOfWeekIso;
            $weekdays[$dow] += (int) $rows->sum('cnt');
        }

        return [
            'labels' => ['Пн', 'Вт', 'Ср', 'Чт', 'Пт', 'Сб', 'Вс'],
            'datasets' => [[
                'label' => 'Кол-во заказов',
                'data' => array_values($weekdays),
                'backgroundColor' => '#3b82f6',
                'borderRadius' => 4,
            ]],
        ];
    }

    protected function buildHourlyChartData(Collection $raw): array
    {
        $byHour = $raw->groupBy('hour');
        $hours = array_fill(0, 24, 0);

        foreach ($byHour as $hour => $rows) {
            $hours[(int) $hour] = (int) $rows->sum('cnt');
        }

        $labels = [];
        for ($h = 0; $h < 24; $h++) {
            $labels[] = str_pad($h, 2, '0', STR_PAD_LEFT);
        }

        return [
            'labels' => $labels,
            'datasets' => [[
                'label' => 'Кол-во заказов',
                'data' => array_values($hours),
                'backgroundColor' => '#10b981',
                'borderRadius' => 4,
            ]],
        ];
    }

    // ─── Таблица продаж ─────────────────────────────────────────────

    protected function buildTableData(Collection $raw, Collection $stores): array
    {
        [$dates, $dateLabels] = $this->getDateRange();

        // store_id → date → {cnt, sum}
        $byStoreDate = $raw->groupBy('store_id')->map(fn($rows) =>
            $rows->groupBy('date')->map(fn($hrs) => [
                'cnt' => (int) $hrs->sum('cnt'),
                'sum' => (float) $hrs->sum('total_sum'),
            ])
        );

        $storeRows = [];
        $summaryDays = array_fill(0, count($dates), ['cnt' => 0, 'sum' => 0]);
        $grandCnt = 0;
        $grandSum = 0;

        foreach ($byStoreDate as $storeId => $dateCells) {
            $row = [
                'name' => $this->storeLabel($stores, $storeId),
                'days' => [],
                'totalCnt' => 0,
                'totalSum' => 0,
            ];

            foreach ($dates as $idx => $date) {
                $cell = $dateCells[$date] ?? ['cnt' => 0, 'sum' => 0];
                $row['days'][] = $cell;
                $row['totalCnt'] += $cell['cnt'];
                $row['totalSum'] += $cell['sum'];
                $summaryDays[$idx]['cnt'] += $cell['cnt'];
                $summaryDays[$idx]['sum'] += $cell['sum'];
            }

            $grandCnt += $row['totalCnt'];
            $grandSum += $row['totalSum'];
            $storeRows[] = $row;
        }

        return [
            'dateLabels' => $dateLabels,
            'stores' => $storeRows,
            'summaryDays' => $summaryDays,
            'grandCnt' => $grandCnt,
            'grandSum' => $grandSum,
        ];
    }
}
