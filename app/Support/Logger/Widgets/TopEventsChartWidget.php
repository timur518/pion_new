<?php

namespace App\Support\Logger\Widgets;

use Illuminate\Contracts\Support\Htmlable;
use MrAdder\FilamentLogger\Support\ActivityAnalytics;
use MrAdder\FilamentLogger\Widgets\TopEventsChartWidget as BaseWidget;

class TopEventsChartWidget extends BaseWidget
{
    protected function getData(): array
    {
        $data = app(ActivityAnalytics::class)->topEvents($this->days, $this->limit);

        return [
            'labels' => $data['labels'],
            'datasets' => [[
                'label' => 'События',
                'data' => $data['values'],
                'backgroundColor' => [
                    '#14b8a6',
                    '#0d9488',
                    '#0f766e',
                    '#115e59',
                    '#134e4a',
                ],
            ]],
        ];
    }

    public function getHeading(): string | Htmlable | null
    {
        return $this->activityReviewHeadingForPlaybook('Топ событий', 'all_activity');
    }
}
