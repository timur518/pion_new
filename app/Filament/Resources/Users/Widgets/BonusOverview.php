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
            Stat::make('Покупателей с бонусами', (clone $users)->where('bonus_balance', '>', 0)
                ->whereHas('roles', fn ($query) => $query->where('name', 'customer'))->count()),
            Stat::make('Баллов на балансе', (clone $users)->sum('bonus_balance')),
            Stat::make('Начислено за всё время', (int) $totals->credited + (int) $totals->returned),
            Stat::make('Списано за всё время', (int) $totals->debited + (int) $totals->revoked),
        ];
    }
}
