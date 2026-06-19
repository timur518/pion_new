<?php

namespace App\Support\Logger\Widgets;

use Illuminate\Contracts\Support\Htmlable;
use MrAdder\FilamentLogger\Support\ActivityAnalytics;
use MrAdder\FilamentLogger\Widgets\HighRiskActionsChartWidget as BaseWidget;

class HighRiskActionsChartWidget extends BaseWidget
{
    protected function getData(): array
    {
        $data = app(ActivityAnalytics::class)->highRiskActions($this->days, $this->limit);

        return [
            'labels' => $data['labels'],
            'datasets' => [[
                'label' => 'Рискованные события',
                'data' => $data['values'],
                'backgroundColor' => [
                    '#ef4444',
                    '#dc2626',
                    '#b91c1c',
                    '#991b1b',
                    '#7f1d1d',
                ],
            ]],
        ];
    }

    public function getHeading(): string | Htmlable | null
    {
        return $this->activityReviewHeadingForPlaybook('Рискованные действия', 'high_risk_incidents');
    }
}
