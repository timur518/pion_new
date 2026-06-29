<?php

namespace App\Filament\Widgets;

use App\Enums\OrderStatus;
use App\Models\Order;
use Carbon\Carbon;
use Filament\Forms\Components\DatePicker;
use Filament\Schemas\Schema;
use Filament\Widgets\ChartWidget;
use Filament\Widgets\ChartWidget\Concerns\HasFiltersSchema;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class CancelledOrdersChartWidget extends ChartWidget
{
    use HasFiltersSchema;

    protected static bool $isDiscovered = false;
    protected static ?int $sort = 6;
    protected int | string | array $columnSpan = 'full';

    protected static ?string $heading = 'График отменённых заказов';
    protected static ?string $maxHeight = '350px';

    public function filtersSchema(Schema $schema): Schema
    {
        return $schema->components([
            DatePicker::make('startDate')
                ->label('Дата от')
                ->native(false)
                ->default(now()->subDays(30)->format('Y-m-d')),
            DatePicker::make('endDate')
                ->label('Дата до')
                ->native(false)
                ->default(now()->format('Y-m-d')),
        ]);
    }

    protected function getData(): array
    {
        $startDate = $this->filters['startDate'] ?? now()->subDays(30)->format('Y-m-d');
        $endDate = $this->filters['endDate'] ?? now()->format('Y-m-d');

        $from = Carbon::parse($startDate);
        $to = Carbon::parse($endDate);

        $user = Auth::user();
        $cityId = null;
        if ($user && $user->hasRole('city_admin') && $user->city_id) {
            $cityId = $user->city_id;
        }

        $rows = Order::query()
            ->withoutGlobalScopes()
            ->where('status', OrderStatus::CANCELLED->value)
            ->whereDate('created_at', '>=', $from)
            ->whereDate('created_at', '<=', $to)
            ->when($cityId, fn($q) => $q->where('city_id', $cityId))
            ->select(
                DB::raw('DATE(created_at) as date'),
                DB::raw('COUNT(*) as cnt'),
            )
            ->groupBy(DB::raw('DATE(created_at)'))
            ->orderBy('date')
            ->get()
            ->keyBy('date');

        $dates = [];
        $labels = [];
        $data = [];
        $current = $from->copy();

        while ($current->lte($to)) {
            $key = $current->format('Y-m-d');
            $dates[] = $key;
            $labels[] = $current->format('d.m');
            $data[] = isset($rows[$key]) ? (int) $rows[$key]->cnt : 0;
            $current->addDay();
        }

        return [
            'labels' => $labels,
            'datasets' => [
                [
                    'label' => 'Отменённые заказы',
                    'data' => $data,
                    'borderColor' => '#ef4444',
                    'backgroundColor' => 'rgba(239, 68, 68, 0.15)',
                    'tension' => 0.3,
                    'fill' => true,
                ],
            ],
        ];
    }

    protected function getType(): string
    {
        return 'line';
    }
}
