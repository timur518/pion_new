<?php

namespace App\Support\Logger\Widgets;

use Filament\Widgets\StatsOverviewWidget\Stat;
use MrAdder\FilamentLogger\Support\ActivityAnalytics;
use MrAdder\FilamentLogger\Support\ActivityReviewLink;
use MrAdder\FilamentLogger\Widgets\ActivityOverviewWidget as BaseWidget;

class ActivityOverviewWidget extends BaseWidget
{
    protected ?string $heading = 'Обзор активности';

    protected function getStats(): array
    {
        $overview = app(ActivityAnalytics::class)->overview($this->days);

        return [
            $this->withDrillDown(
                Stat::make('Всего действий', (string) $overview['total'])
                    ->description("За {$this->days} дней")
                    ->color('primary'),
                'all_activity',
            ),
            $this->withDrillDown(
                Stat::make('Высокий риск', (string) $overview['high_risk'])
                    ->description('Обнаружены рискованные действия')
                    ->color('danger'),
                'high_risk_incidents',
            ),
            $this->withDrillDown(
                Stat::make('Неудачные входы', (string) $overview['failed_logins'])
                    ->description('Ошибки аутентификации')
                    ->color('warning'),
                'failed_logins',
            ),
            $this->withDrillDown(
                Stat::make('Уникальные пользователи', (string) $overview['unique_actors'])
                    ->description('Зарегистрировано уникальных пользователей')
                    ->color('success'),
                'all_activity',
            ),
        ];
    }
}
