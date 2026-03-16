<?php

namespace App\Filament\Widgets;

use App\Enums\OrderStatus;
use App\Models\Store;
use Filament\Tables;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget as BaseWidget;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;

class StoreStatsWidget extends BaseWidget
{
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
        // Global Scope автоматически фильтрует магазины по городу для city_admin
        return $table
            ->heading($this->getTableHeading())
            ->query(
                Store::query()
                    ->with('city')
                    ->withCount([
                        'orders as orders_count' => function (Builder $query) {
                            $query->where('status', '!=', OrderStatus::CANCELLED->value);
                        }
                    ])
                    ->withSum([
                        'orders as revenue' => function (Builder $query) {
                            $query->where('status', '!=', OrderStatus::CANCELLED->value);
                        }
                    ], 'total')
            )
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

