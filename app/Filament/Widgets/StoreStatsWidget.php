<?php

namespace App\Filament\Widgets;

use App\Enums\OrderStatus;
use App\Models\Store;
use Filament\Forms\Components\DatePicker;
use Filament\Tables;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\Indicator;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget as BaseWidget;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;

class StoreStatsWidget extends BaseWidget
{
    protected static bool $isDiscovered = false;
    protected static ?int $sort = 5;
    protected int | string | array $columnSpan = 'full';

    protected function getTableHeading(): string
    {
        $user = Auth::user();
        $heading = 'Статистика по магазинам';

        if ($user && $user->hasRole('city_admin') && $user->city) {
            $heading .= ' (' . $user->city->name . ')';
        }

        return $heading;
    }

    public function table(Table $table): Table
    {
        return $table
            ->heading($this->getTableHeading())
            // Closure читает $this->tableFilters при каждом рендере, пробрасывая
            // даты внутрь withCount/withSum — единственный способ фильтровать
            // по дате до агрегации, не добавляя JOIN к основному запросу.
            ->query(function () {
                $filters  = $this->tableFilters['date_range'] ?? [];
                $dateFrom = $filters['date_from'] ?? null;
                $dateTo   = $filters['date_to']   ?? null;

                return Store::query()
                    ->with('city')
                    ->withCount([
                        'orders as orders_count' => function (Builder $query) use ($dateFrom, $dateTo) {
                            $query->where('status', '!=', OrderStatus::CANCELLED->value)
                                  ->when($dateFrom, fn($q) => $q->whereDate('created_at', '>=', $dateFrom))
                                  ->when($dateTo,   fn($q) => $q->whereDate('created_at', '<=', $dateTo));
                        },
                    ])
                    ->withSum([
                        'orders as revenue' => function (Builder $query) use ($dateFrom, $dateTo) {
                            $query->whereNotIn('status', [
                                        OrderStatus::CANCELLED->value,
                                        OrderStatus::NEW->value,
                                    ])
                                  ->when($dateFrom, fn($q) => $q->whereDate('created_at', '>=', $dateFrom))
                                  ->when($dateTo,   fn($q) => $q->whereDate('created_at', '<=', $dateTo));
                        },
                    ], 'total');
            })
            ->filters([
                Filter::make('date_range')
                    ->form([
                        DatePicker::make('date_from')
                            ->label('Дата от')
                            ->native(false),
                        DatePicker::make('date_to')
                            ->label('Дата до')
                            ->native(false),
                    ])
                    // Даты применяются в базовом запросе — здесь no-op
                    ->query(fn($query) => $query)
                    ->indicateUsing(function (array $data): array {
                        $indicators = [];
                        if ($data['date_from'] ?? null) {
                            $indicators[] = Indicator::make('С ' . Carbon::parse($data['date_from'])->format('d.m.Y'))
                                ->removeField('date_from');
                        }
                        if ($data['date_to'] ?? null) {
                            $indicators[] = Indicator::make('По ' . Carbon::parse($data['date_to'])->format('d.m.Y'))
                                ->removeField('date_to');
                        }
                        return $indicators;
                    }),
            ])
            ->columns([
                TextColumn::make('city.name')
                    ->label('Название магазина')
                    ->searchable()
                    ->sortable()
                    ->default('—')
                    ->description(fn ($record) => $record->address),

                TextColumn::make('orders_count')
                    ->label('Кол-во заказов')
                    ->sortable()
                    ->alignCenter()
                    ->badge()
                    ->color('primary')
                    ->default(0),

                TextColumn::make('revenue')
                    ->label('Выручка')
                    ->sortable()
                    ->money('RUB')
                    ->alignEnd()
                    ->default(0),
            ])
            ->defaultSort('revenue', 'desc')
            ->paginated([10, 25, 50])
            ->emptyStateHeading('Нет данных по магазинам')
            ->emptyStateDescription('Статистика по магазинам появится после первых заказов')
            ->emptyStateIcon('heroicon-o-building-storefront');
    }
}

