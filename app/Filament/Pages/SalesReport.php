<?php

namespace App\Filament\Pages;

use App\Enums\OrderStatus;
use App\Models\City;
use App\Models\Order;
use App\Models\Store;
use BezhanSalleh\FilamentShield\Traits\HasPageShield;
use Carbon\Carbon;
use Filament\Pages\Page;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class SalesReport extends Page
{
    use HasPageShield;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-chart-bar';
    protected static ?string $navigationLabel = 'Отчет продаж';
    protected static ?string $title = 'Отчет продаж';
    protected static string|\UnitEnum|null $navigationGroup = 'Маркетинг';
    protected static ?int $navigationSort = 4;

    protected string $view = 'filament.pages.sales-report';

    public ?string $dateFrom = null;
    public ?string $dateTo = null;
    public ?int $selectedCityId = null;

    public function mount(): void
    {
        $user = Auth::user();

        $this->dateTo = Carbon::now()->format('Y-m-d');
        $this->dateFrom = Carbon::now()->subDays(30)->format('Y-m-d');

        if ($user->hasRole('city_admin') && $user->city_id) {
            $this->selectedCityId = $user->city_id;
        }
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

    public function updatedDateFrom(): void {}
    public function updatedDateTo(): void {}
    public function updatedSelectedCityId(): void {}

    /**
     * Базовый запрос заказов с фильтрами (без new и cancelled)
     */
    protected function baseOrdersQuery()
    {
        return Order::query()
            ->withoutGlobalScopes()
            ->whereNotIn('status', [
                OrderStatus::NEW->value,
                OrderStatus::CANCELLED->value,
            ])
            ->when($this->dateFrom, fn($q) => $q->whereDate('created_at', '>=', $this->dateFrom))
            ->when($this->dateTo, fn($q) => $q->whereDate('created_at', '<=', $this->dateTo))
            ->when($this->selectedCityId, fn($q) => $q->where('city_id', $this->selectedCityId));
    }

    /**
     * График 1: Продажи по дням — линия для каждого магазина
     */
    public function getSalesChartData(): array
    {
        $query = $this->baseOrdersQuery();

        // Получаем данные сгруппированные по store_id и дате
        $rows = (clone $query)
            ->select(
                'store_id',
                DB::raw('DATE(created_at) as date'),
                DB::raw('SUM(total) as day_total')
            )
            ->groupBy('store_id', DB::raw('DATE(created_at)'))
            ->orderBy('date')
            ->get();

        // Определяем диапазон дат
        $from = Carbon::parse($this->dateFrom);
        $to = Carbon::parse($this->dateTo);
        $labels = [];
        $current = $from->copy();
        while ($current->lte($to)) {
            $labels[] = $current->format('d.m');
            $current->addDay();
        }

        // Получаем магазины из результата
        $storeIds = $rows->pluck('store_id')->unique()->filter()->values();
        $stores = Store::withoutGlobalScopes()
            ->whereIn('id', $storeIds)
            ->with('city')
            ->get()
            ->keyBy('id');

        // Группируем данные по магазину
        $grouped = $rows->groupBy('store_id');

        $colors = [
            '#f59e0b', '#3b82f6', '#10b981', '#ef4444', '#8b5cf6',
            '#ec4899', '#14b8a6', '#f97316', '#6366f1', '#84cc16',
        ];

        $datasets = [];
        $i = 0;
        foreach ($storeIds as $storeId) {
            $store = $stores->get($storeId);
            $storeLabel = $store
                ? ($store->city?->name ?? '') . ' — ' . $store->address
                : "Магазин #{$storeId}";

            $storeRows = $grouped->get($storeId, collect())->keyBy('date');
            $data = [];
            $current = $from->copy();
            while ($current->lte($to)) {
                $dateKey = $current->format('Y-m-d');
                $data[] = (float) ($storeRows[$dateKey]->day_total ?? 0);
                $current->addDay();
            }

            $color = $colors[$i % count($colors)];
            $datasets[] = [
                'label' => $storeLabel,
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

    /**
     * График 2: Продажи по дням недели (столбчатый)
     */
    public function getWeekdayChartData(): array
    {
        $query = $this->baseOrdersQuery();

        // SQLite uses strftime, MySQL uses DAYOFWEEK
        $driver = DB::getDriverName();

        if ($driver === 'sqlite') {
            // strftime('%w') returns 0=Sunday, 1=Monday...6=Saturday
            $rows = (clone $query)
                ->select(
                    DB::raw("CAST(strftime('%w', created_at) AS INTEGER) as dow"),
                    DB::raw('COUNT(*) as cnt')
                )
                ->groupBy('dow')
                ->get()
                ->keyBy('dow');
            // Convert: 0=Sun -> 7, 1=Mon -> 1, etc.
            $mapped = [];
            for ($d = 1; $d <= 7; $d++) {
                $sqliteDow = $d % 7; // Mon=1, Tue=2...Sat=6, Sun=0
                $mapped[$d] = (int) ($rows[$sqliteDow]->cnt ?? 0);
            }
        } else {
            // MySQL DAYOFWEEK: 1=Sunday, 2=Monday...7=Saturday
            $rows = (clone $query)
                ->select(
                    DB::raw('DAYOFWEEK(created_at) as dow'),
                    DB::raw('COUNT(*) as cnt')
                )
                ->groupBy('dow')
                ->get()
                ->keyBy('dow');
            $mapped = [];
            // Mon=2, Tue=3, Wed=4, Thu=5, Fri=6, Sat=7, Sun=1
            $dayMap = [2, 3, 4, 5, 6, 7, 1];
            foreach ($dayMap as $idx => $mysqlDow) {
                $mapped[$idx + 1] = (int) ($rows[$mysqlDow]->cnt ?? 0);
            }
        }

        $labels = ['Пн', 'Вт', 'Ср', 'Чт', 'Пт', 'Сб', 'Вс'];
        $data = array_values($mapped);

        return [
            'labels' => $labels,
            'datasets' => [[
                'label' => 'Кол-во заказов',
                'data' => $data,
                'backgroundColor' => '#3b82f6',
                'borderRadius' => 4,
            ]],
        ];
    }

    /**
     * График 3: Продажи по часам суток (столбчатый)
     */
    public function getHourlyChartData(): array
    {
        $query = $this->baseOrdersQuery();

        $driver = DB::getDriverName();

        if ($driver === 'sqlite') {
            $rows = (clone $query)
                ->select(
                    DB::raw("CAST(strftime('%H', created_at) AS INTEGER) as hr"),
                    DB::raw('COUNT(*) as cnt')
                )
                ->groupBy('hr')
                ->get()
                ->keyBy('hr');
        } else {
            $rows = (clone $query)
                ->select(
                    DB::raw('HOUR(created_at) as hr'),
                    DB::raw('COUNT(*) as cnt')
                )
                ->groupBy('hr')
                ->get()
                ->keyBy('hr');
        }

        $labels = [];
        $data = [];
        for ($h = 0; $h < 24; $h++) {
            $labels[] = str_pad($h, 2, '0', STR_PAD_LEFT);
            $data[] = (int) ($rows[$h]->cnt ?? 0);
        }

        return [
            'labels' => $labels,
            'datasets' => [[
                'label' => 'Кол-во заказов',
                'data' => $data,
                'backgroundColor' => '#10b981',
                'borderRadius' => 4,
            ]],
        ];
    }
}
