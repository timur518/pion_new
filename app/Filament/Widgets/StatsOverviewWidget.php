<?php

namespace App\Filament\Widgets;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\User;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Facades\Auth;

class StatsOverviewWidget extends BaseWidget
{
    protected static ?int $sort = 1;
    protected int | array | null $columns = 4;

    protected function getStats(): array
    {
        $user = Auth::user();

        // 1. Всего клиентов (users с ролью customer)
        // Global Scope автоматически фильтрует по городу для city_admin
        $totalCustomers = User::role('customer')->count();

        // 2. Всего заказов
        // Global Scope автоматически фильтрует по городу для city_admin
        $totalOrders = Order::count();

        // 3. Заказы в работе (статус != Завершен / Отменен)
        $ordersInProgress = Order::whereNotIn('status', [
            OrderStatus::COMPLETED->value,
            OrderStatus::NEW->value,
            OrderStatus::CANCELLED->value,
        ])->count();

        // 4. Всего выручка (статус != отменен)
        $paidOrdersQuery = Order::where('status', '!=', OrderStatus::CANCELLED->value)
            ->where('status', '!=', OrderStatus::NEW->value);

        $totalRevenue = (clone $paidOrdersQuery)->sum('total');

        // 5. Средний чек
        $avgCheck = (clone $paidOrdersQuery)->avg('total');

        // 6. Рекордный заказ
        $maxOrder = (clone $paidOrdersQuery)->max('total');

        // 7. Последний заказ (любой, кроме отменённых)
        $lastOrder = Order::where('status', '!=', OrderStatus::CANCELLED->value)
            ->latest('created_at')
            ->first();

        $lastSaleText = '—';
        if ($lastOrder) {
            $diffMinutes = (int) $lastOrder->created_at->diffInMinutes(now());
            if ($diffMinutes < 60) {
                $lastSaleText = $diffMinutes . 'мин назад';
            } elseif ($diffMinutes < 1440) {
                $lastSaleText = (int) ($diffMinutes / 60) . 'ч назад';
            } else {
                $lastSaleText = (int) ($diffMinutes / 1440) . 'дн назад';
            }
        }

        // 8. Конверсия (% клиентов с хотя бы 1 заказом)
        $customersWithOrders = User::role('customer')
            ->whereHas('orders', fn ($q) => $q->where('status', '!=', OrderStatus::CANCELLED->value))
            ->count();
        $conversionRate = $totalCustomers > 0
            ? round(($customersWithOrders / $totalCustomers) * 100, 1)
            : 0;

        return [
            Stat::make('Всего клиентов', $totalCustomers)
                ->description('Зарегистрированных')
                ->descriptionIcon('heroicon-o-user-group')
                ->color('success'),

            Stat::make('Всего заказов', $totalOrders)
                ->description('За все время')
                ->descriptionIcon('heroicon-o-shopping-bag')
                ->color('primary'),

            Stat::make('Заказы в работе', $ordersInProgress)
                ->description('Активные заказы')
                ->descriptionIcon('heroicon-o-clock')
                ->color('warning'),

            Stat::make('Общая выручка', number_format($totalRevenue, 0, ',', ' ') . ' ₽')
                ->description('Без учета отмененных')
                ->descriptionIcon('heroicon-o-currency-dollar')
                ->color('success'),

            Stat::make('Средний чек', number_format($avgCheck, 0, ',', ' ') . ' ₽')
                ->description('Без учета отмененных')
                ->descriptionIcon('heroicon-o-calculator')
                ->color('primary'),

            Stat::make('Рекордный заказ', number_format($maxOrder, 0, ',', ' ') . ' ₽')
                ->description('Максимальная сумма')
                ->descriptionIcon('heroicon-o-trophy')
                ->color('warning'),

            Stat::make('Конверсия', $conversionRate . '%')
                ->description($customersWithOrders . ' из ' . $totalCustomers . ' клиентов')
                ->descriptionIcon('heroicon-o-chart-bar')
                ->color('success'),

            Stat::make('Последний заказ', $lastSaleText)
                ->description($lastOrder ? $lastOrder->created_at->format('d.m.Y H:i') : '')
                ->descriptionIcon('heroicon-o-bolt')
                ->color('info'),
        ];
    }
}

