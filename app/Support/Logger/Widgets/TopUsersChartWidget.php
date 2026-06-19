<?php

namespace App\Support\Logger\Widgets;

use Illuminate\Contracts\Support\Htmlable;
use MrAdder\FilamentLogger\Support\ActivityAnalytics;
use MrAdder\FilamentLogger\Widgets\TopUsersChartWidget as BaseWidget;

class TopUsersChartWidget extends BaseWidget
{
    protected function getData(): array
    {
        $data = app(ActivityAnalytics::class)->topUsers($this->days, $this->limit);

        return [
            'labels' => $data['labels'],
            'datasets' => [[
                'label' => 'События',
                'data' => $data['values'],
                'backgroundColor' => [
                    '#0ea5e9',
                    '#0284c7',
                    '#0369a1',
                    '#0891b2',
                    '#155e75',
                ],
            ]],
        ];
    }

    public function getHeading(): string | Htmlable | null
    {
        return $this->activityReviewHeadingForPlaybook('Топ пользователей', 'all_activity');
    }
}
