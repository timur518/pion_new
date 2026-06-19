<?php

namespace App\Filament\Resources\ActivityLog\Pages;

use App\Support\Logger\Widgets\ActivityOverviewWidget;
use App\Support\Logger\Widgets\ActivityTrendChartWidget;
use App\Support\Logger\Widgets\HighRiskActionsChartWidget;
use App\Support\Logger\Widgets\TopEventsChartWidget;
use App\Support\Logger\Widgets\TopUsersChartWidget;
use App\Filament\Resources\ActivityLog\ActivityLogResource;
use Filament\Actions\ActionGroup;
use MrAdder\FilamentLogger\Resources\ActivityResource\Pages\ListActivities as BaseListActivities;

class ListActivities extends BaseListActivities
{
    public static function getResource(): string
    {
        return ActivityLogResource::class;
    }

    public function getHeaderWidgetsColumns(): int | array
    {
        return 2;
    }

    protected function makeTab(string $label): \Filament\Schemas\Components\Tabs\Tab
    {
        return \Filament\Schemas\Components\Tabs\Tab::make($label);
    }

    protected function getHeaderWidgets(): array
    {
        if (! config('filament-logger.dashboard.enabled', true)) {
            return [];
        }

        $days = (int) config('filament-logger.dashboard.lookback_days', 30);
        $limit = (int) config('filament-logger.dashboard.top_limit', 5);

        return [
            ActivityOverviewWidget::make(['days' => $days]),
            ActivityTrendChartWidget::make(['days' => $days]),
            TopUsersChartWidget::make(['days' => $days, 'limit' => $limit]),
            TopEventsChartWidget::make(['days' => $days, 'limit' => $limit]),
            HighRiskActionsChartWidget::make(['days' => $days, 'limit' => $limit]),
        ];
    }

//    protected function getHeaderActions(): array
//    {
//        $actions = parent::getHeaderActions();
//
//        // Переводим лейблы кнопок
//        return collect($actions)->map(function ($action) {
//            if ($action instanceof ActionGroup) {
//                $label = $action->getLabel();
//                if ($label === 'Export') {
//                    $action->label('Экспорт');
//                } elseif ($label === 'Playbooks') {
//                    $action->label('Сценарии');
//                }
//            }
//            return $action;
//        })->all();
//    }
}
