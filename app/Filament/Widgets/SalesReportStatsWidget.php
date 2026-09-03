<?php

namespace App\Filament\Widgets;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\User;
use Filament\Widgets\Concerns\InteractsWithPageFilters;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class SalesReportStatsWidget extends BaseWidget
{
    use InteractsWithPageFilters;

    protected static bool $isDiscovered = false;

    protected int | array | null $columns = 4;

    protected function getStats(): array
    {
        $cityId = $this->getEffectiveCityId();
        $dateFrom = $this->getFilter('dateFrom');
        $dateTo = $this->getFilter('dateTo');
        $onlyYandexDirect = (bool) $this->getFilter('onlyYandexDirect', false);

        $registeredCustomers = User::role('customer')
            ->withoutGlobalScopes()
            ->when($cityId, fn (Builder $query, int $cityId) => $query->where('city_id', $cityId))
            ->when($dateFrom, fn (Builder $query) => $query->whereDate('created_at', '>=', $dateFrom))
            ->when($dateTo, fn (Builder $query) => $query->whereDate('created_at', '<=', $dateTo))
            ->count();

        $paidOrdersQuery = $this->applyOrderFilters(Order::query(), true, $dateFrom, $dateTo, $cityId, $onlyYandexDirect);

        $buyers = (clone $paidOrdersQuery)
            ->whereNotNull('user_id')
            ->distinct()
            ->count('user_id');

        $firstOrderQuery = $this->applyOrderFilters(Order::query()->whereNotNull('user_id'), false, $dateFrom, $dateTo, $cityId, $onlyYandexDirect)
            ->select('user_id', DB::raw('MIN(created_at) as first_order_at'))
            ->groupBy('user_id');

        $firstTimeBuyers = DB::query()
            ->fromSub($firstOrderQuery, 'first_orders')
            ->when($dateFrom, fn ($query) => $query->whereDate('first_order_at', '>=', $dateFrom))
            ->when($dateTo, fn ($query) => $query->whereDate('first_order_at', '<=', $dateTo))
            ->count();

        $revenue = (clone $paidOrdersQuery)->sum('total');

        return [
            Stat::make('Новые пользователи', number_format($registeredCustomers, 0, ',', ' '))
                ->description('Регистрация пользователей за выбранный период')
                ->descriptionIcon('heroicon-o-user-plus')
                ->icon('heroicon-o-user-plus')
                ->color('primary'),

            Stat::make('Покупатели', number_format($buyers, 0, ',', ' '))
                ->description('Пользователи, у которых есть заказы за период')
                ->descriptionIcon('heroicon-o-shopping-bag')
                ->icon('heroicon-o-shopping-bag')
                ->color('warning'),

            Stat::make('Впервые купили', number_format($firstTimeBuyers, 0, ',', ' '))
                ->description('Первый заказ пришёлся на выбранный период')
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
        return $this->applyOrderFiltersWithContext(
            $query,
            $includeDateRange,
            $this->getFilter('dateFrom'),
            $this->getFilter('dateTo'),
            $this->getEffectiveCityId(),
            (bool) $this->getFilter('onlyYandexDirect', false),
        );
    }

    protected function applyOrderFiltersWithContext(
        Builder $query,
        bool $includeDateRange,
        ?string $dateFrom,
        ?string $dateTo,
        ?int $cityId,
        bool $onlyYandexDirect,
    ): Builder
    {
        $query->withoutGlobalScopes()
            ->whereNotIn('status', [
                OrderStatus::NEW->value,
                OrderStatus::CANCELLED->value,
            ])
            ->when($cityId, fn (Builder $query, int $cityId) => $query->where('city_id', $cityId))
            ->when($onlyYandexDirect, fn (Builder $query) => $query->where('utm_source', 'yandex'));

        if ($includeDateRange) {
            $query
                ->when($dateFrom, fn (Builder $query) => $query->whereDate('created_at', '>=', $dateFrom))
                ->when($dateTo, fn (Builder $query) => $query->whereDate('created_at', '<=', $dateTo));
        }

        return $query;
    }

    protected function getEffectiveCityId(): ?int
    {
        $user = Auth::user();

        if ($user instanceof User && $user->hasRole('city_admin') && $user->city_id) {
            return (int) $user->city_id;
        }

        return $this->getFilter('selectedCityId');
    }

    protected function getFilter(string $key, mixed $default = null): mixed
    {
        return $this->pageFilters[$key] ?? $default;
    }
}
