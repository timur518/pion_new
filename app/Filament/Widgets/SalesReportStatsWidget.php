<?php

namespace App\Filament\Widgets;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\User;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class SalesReportStatsWidget extends BaseWidget
{
    protected static bool $isDiscovered = false;

    protected int | array | null $columns = 4;

    public ?string $dateFrom = null;

    public ?string $dateTo = null;

    public ?int $selectedCityId = null;

    public bool $onlyYandexDirect = false;

    protected function getStats(): array
    {
        $cityId = $this->getEffectiveCityId();

        $registeredCustomers = User::role('customer')
            ->withoutGlobalScopes()
            ->when($cityId, fn (Builder $query, int $cityId) => $query->where('city_id', $cityId))
            ->when($this->dateFrom, fn (Builder $query) => $query->whereDate('created_at', '>=', $this->dateFrom))
            ->when($this->dateTo, fn (Builder $query) => $query->whereDate('created_at', '<=', $this->dateTo))
            ->count();

        $paidOrdersQuery = $this->applyOrderFilters(Order::query(), true);

        $buyers = (clone $paidOrdersQuery)
            ->whereNotNull('user_id')
            ->distinct()
            ->count('user_id');

        $firstOrderQuery = $this->applyOrderFilters(Order::query()->whereNotNull('user_id'), false)
            ->select('user_id', DB::raw('MIN(created_at) as first_order_at'))
            ->groupBy('user_id');

        $firstTimeBuyers = DB::query()
            ->fromSub($firstOrderQuery, 'first_orders')
            ->when($this->dateFrom, fn ($query) => $query->whereDate('first_order_at', '>=', $this->dateFrom))
            ->when($this->dateTo, fn ($query) => $query->whereDate('first_order_at', '<=', $this->dateTo))
            ->count();

        $revenue = (clone $paidOrdersQuery)->sum('total');

        return [
            Stat::make('Зарегистрированы за период', number_format($registeredCustomers, 0, ',', ' '))
                ->description('users.created_at')
                ->descriptionIcon('heroicon-o-user-plus')
                ->icon('heroicon-o-user-plus')
                ->color('primary'),

            Stat::make('Покупатели', number_format($buyers, 0, ',', ' '))
                ->description('users has orders.created_at')
                ->descriptionIcon('heroicon-o-shopping-bag')
                ->icon('heroicon-o-shopping-bag')
                ->color('warning'),

            Stat::make('Впервые купили', number_format($firstTimeBuyers, 0, ',', ' '))
                ->description('first order.created_at')
                ->descriptionIcon('heroicon-o-bolt')
                ->icon('heroicon-o-bolt')
                ->color('success'),

            Stat::make('Выручка за период', number_format($revenue, 0, ',', ' ') . ' ₽')
                ->description('По оплаченным заказам')
                ->descriptionIcon('heroicon-o-currency-dollar')
                ->icon('heroicon-o-currency-dollar')
                ->color('danger'),
        ];
    }

    protected function applyOrderFilters(Builder $query, bool $includeDateRange = true): Builder
    {
        $query->withoutGlobalScopes()
            ->whereNotIn('status', [
                OrderStatus::NEW->value,
                OrderStatus::CANCELLED->value,
            ])
            ->when($this->getEffectiveCityId(), fn (Builder $query, int $cityId) => $query->where('city_id', $cityId))
            ->when($this->onlyYandexDirect, fn (Builder $query) => $query->where('utm_source', 'yandex'));

        if ($includeDateRange) {
            $query
                ->when($this->dateFrom, fn (Builder $query) => $query->whereDate('created_at', '>=', $this->dateFrom))
                ->when($this->dateTo, fn (Builder $query) => $query->whereDate('created_at', '<=', $this->dateTo));
        }

        return $query;
    }

    protected function getEffectiveCityId(): ?int
    {
        $user = Auth::user();

        if ($user instanceof User && $user->hasRole('city_admin') && $user->city_id) {
            return (int) $user->city_id;
        }

        return $this->selectedCityId;
    }
}
