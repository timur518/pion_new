<?php

namespace App\Support\Logger\Widgets;

use Illuminate\Contracts\Support\Htmlable;
use MrAdder\FilamentLogger\Support\ActivityAnalytics;
use MrAdder\FilamentLogger\Widgets\ActivityTrendChartWidget as BaseWidget;

class ActivityTrendChartWidget extends BaseWidget
{
    protected function getData(): array
    {
        $trend = app(ActivityAnalytics::class)->trend($this->days);

        return [
            'labels' => $trend['labels'],
            'datasets' => [[
                'label' => 'Активность',
                'data' => $trend['values'],
                'borderColor' => '#0f766e',
                'backgroundColor' => 'rgba(15, 118, 110, 0.15)',
                'tension' => 0.3,
                'fill' => true,
            ]],
        ];
    }

    public function getHeading(): string | Htmlable | null
    {
        return $this->activityReviewHeadingForPlaybook('Тренд активности', 'all_activity');
    }
}
