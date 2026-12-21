<?php

namespace App\Filament\Resources\Users\Widgets;

use App\Filament\Resources\Users\UserResource;
use App\Models\BonusTransaction;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class BonusOverview extends StatsOverviewWidget
{
    protected function getStats(): array
    {
        $users = UserResource::getEloquentQuery();
        $totals = BonusTransaction::query()
            ->when(! auth()->user()?->hasRole('super_admin'), fn ($query) => $query
                ->whereIn('user_id', UserResource::getEloquentQuery()->select('users.id')))
            ->whereNotNull('approved_at')
            ->toBase()
            ->selectRaw(
                'SUM(CASE WHEN points > 0 THEN points ELSE 0 END) AS credited,
                 SUM(CASE WHEN points < 0 THEN -points ELSE 0 END) AS debited,
                 SUM(CASE WHEN reversal_delta > 0 THEN reversal_delta ELSE 0 END) AS returned,
                 SUM(CASE WHEN reversal_delta < 0 THEN -reversal_delta ELSE 0 END) AS revoked'
            )->first();

        return [
            Stat::make('Покупатели', (clone $users)->where('bonus_balance', '>', 0)
                ->whereHas('roles', fn ($query) => $query->where('name', 'customer'))->count())
                ->description('С бонусами')
                ->descriptionIcon('heroicon-o-user-group')
                ->descriptionColor('info'),
            Stat::make('Бонусный баланс', (clone $users)->sum('bonus_balance'))
                ->description('Баллов на счетах')
                ->descriptionIcon('heroicon-o-wallet')
                ->descriptionColor('warning'),
            Stat::make('Начислено', (int) $totals->credited + (int) $totals->returned)
                ->description('За всё время')
                ->descriptionIcon('heroicon-o-arrow-down-circle')
                ->descriptionColor('success'),
            Stat::make('Списано', (int) $totals->debited + (int) $totals->revoked)
                ->description('За всё время')
                ->descriptionIcon('heroicon-o-arrow-up-circle')
                ->descriptionColor('danger'),
        ];
    }
}
