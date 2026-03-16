<?php

namespace App\Filament\Widgets;

use App\Enums\OrderStatus;
use App\Models\Order;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget as BaseWidget;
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
        // Внутренний запрос с группировкой — CityScope применяется автоматически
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
            ->groupBy('utm_source', 'utm_campaign');

        // Оборачиваем подзапрос и алиасируем как 'orders', чтобы Filament мог
        // применить тай-брейкер ORDER BY orders.id без конфликта с only_full_group_by.
        // orders.id во внешнем запросе ссылается на MIN(id) из подзапроса.
        $query = Order::query()
            ->withoutGlobalScopes()
            ->fromSub($inner, 'orders')
            ->select('*');

        return $table
            ->heading($this->getTableHeading())
            ->query($query)
            ->columns([
                TextColumn::make('utm_source')
                    ->label('Источник')
                    ->icon('heroicon-o-arrow-top-right-on-square')
                    ->iconColor('primary')
                    ->formatStateUsing(fn (?string $state) => $state ?: '(не указан)')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('utm_campaign')
                    ->label('Кампания')
                    ->badge()
                    ->color('gray')
                    ->formatStateUsing(fn (?string $state) => $state ?: '—')
                    ->searchable()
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

