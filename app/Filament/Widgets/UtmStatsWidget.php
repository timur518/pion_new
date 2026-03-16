<?php

namespace App\Filament\Widgets;

use App\Enums\OrderStatus;
use App\Models\City;
use App\Models\Order;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\Indicator;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget as BaseWidget;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;

class UtmStatsWidget extends BaseWidget
{
    protected static ?int $sort = 4;
    protected int | string | array $columnSpan = 'full';

    public function getTableRecordKey($record): string
    {
        return ($record->utm_source ?? '__none__') . '|' . ($record->utm_campaign ?? '__none__');
    }

    protected function getTableHeading(): string
    {
        $user = Auth::user();
        $heading = 'Статистика по источникам (UTM)';

        if ($user && $user->hasRole('city_admin') && $user->city) {
            $heading .= ' (' . $user->city->name . ')';
        }

        return $heading;
    }

    public function table(Table $table): Table
    {
        return $table
            ->heading($this->getTableHeading())
            // Closure вызывается при каждой перерисовке, поэтому $this->tableFilters
            // всегда содержит актуальное состояние фильтра. Даты применяются к
            // внутреннему подзапросу (до GROUP BY) — иначе фильтровать по created_at
            // из внешнего запроса невозможно из-за архитектуры с подзапросом.
            ->query(function () {
                $dateFilters = $this->tableFilters['date_range'] ?? [];
                $dateFrom    = $dateFilters['date_from'] ?? null;
                $dateTo      = $dateFilters['date_to']   ?? null;

                // Фильтр по городу доступен только super_admin;
                // для city_admin город уже ограничен через CityScope на Order::query()
                $cityId = $this->tableFilters['city']['city_id'] ?? null;

                $inner = Order::query()
                    ->selectRaw("
                        MIN(id) as id,
                        utm_source,
                        utm_campaign,
                        COUNT(*) as orders_count,
                        SUM(CASE WHEN status != ? THEN total ELSE 0 END) as total_amount,
                        ROUND(
                            SUM(CASE WHEN status != ? THEN total ELSE 0 END)
                            / NULLIF(SUM(CASE WHEN status != ? THEN 1 ELSE 0 END), 0),
                        2) as avg_order
                    ", [
                        OrderStatus::CANCELLED->value,
                        OrderStatus::CANCELLED->value,
                        OrderStatus::CANCELLED->value,
                    ])
                    ->when($dateFrom, fn($q) => $q->whereDate('created_at', '>=', $dateFrom))
                    ->when($dateTo,   fn($q) => $q->whereDate('created_at', '<=', $dateTo))
                    ->when($cityId,   fn($q) => $q->where('city_id', $cityId))
                    ->groupBy('utm_source', 'utm_campaign');

                // Алиас 'orders' — чтобы тай-брейкер Filament ORDER BY orders.id
                // ссылался на MIN(id) из подзапроса, не конфликтуя с only_full_group_by.
                return Order::query()
                    ->withoutGlobalScopes()
                    ->fromSub($inner, 'orders')
                    ->select('*');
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
                    // Даты уже применены в базовом запросе — здесь no-op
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

                // Фильтр по городу — только для super_admin.
                // city_admin ограничен CityScope и не видит этот фильтр.
                Filter::make('city')
                    ->form([
                        Select::make('city_id')
                            ->label('Город')
                            ->options(City::orderBy('name')->pluck('name', 'id'))
                            ->placeholder('Все города')
                            ->searchable(),
                    ])
                    ->query(fn($query) => $query)
                    ->visible(fn() => Auth::user()?->hasRole('super_admin'))
                    ->indicateUsing(function (array $data): array {
                        if (empty($data['city_id'])) {
                            return [];
                        }
                        $name = City::find($data['city_id'])?->name ?? $data['city_id'];
                        return [
                            Indicator::make('Город: ' . $name)->removeField('city_id'),
                        ];
                    }),
            ])
            ->columns([
                TextColumn::make('utm_source')
                    ->label('Источник')
                    ->icon('heroicon-o-arrow-top-right-on-square')
                    ->iconColor('primary')
                    ->formatStateUsing(fn (?string $state) => $state ?: '(не указан)')
                    ->sortable(),

                TextColumn::make('utm_campaign')
                    ->label('Кампания')
                    ->badge()
                    ->color('gray')
                    ->formatStateUsing(fn (?string $state) => $state ?: '—')
                    ->sortable(),

                TextColumn::make('orders_count')
                    ->label('Кол-во заказов')
                    ->alignCenter()
                    ->badge()
                    ->color('primary')
                    ->suffix(' шт.')
                    ->sortable(),

                TextColumn::make('total_amount')
                    ->label('Сумма заказов')
                    ->money('RUB')
                    ->alignEnd()
                    ->sortable(),

                TextColumn::make('avg_order')
                    ->label('Средний чек')
                    ->money('RUB')
                    ->alignEnd()
                    ->color('success')
                    ->sortable(),
            ])
            ->defaultSort('orders_count', 'desc')
            ->paginated([10, 25, 50])
            ->emptyStateHeading('Нет данных по UTM-меткам')
            ->emptyStateDescription('Статистика появится, когда в заказах будут UTM-параметры')
            ->emptyStateIcon('heroicon-o-chart-bar');
    }
}

