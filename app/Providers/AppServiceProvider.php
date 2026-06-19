<?php

namespace App\Providers;

use App\Support\Logger\Widgets\ActivityOverviewWidget;
use App\Support\Logger\Widgets\ActivityTrendChartWidget;
use App\Support\Logger\Widgets\HighRiskActionsChartWidget;
use App\Support\Logger\Widgets\TopEventsChartWidget;
use App\Support\Logger\Widgets\TopUsersChartWidget;
use Illuminate\Support\ServiceProvider;
use Livewire\Livewire;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Livewire::component('app.support.logger.widgets.activity-overview-widget', ActivityOverviewWidget::class);
        Livewire::component('app.support.logger.widgets.activity-trend-chart-widget', ActivityTrendChartWidget::class);
        Livewire::component('app.support.logger.widgets.high-risk-actions-chart-widget', HighRiskActionsChartWidget::class);
        Livewire::component('app.support.logger.widgets.top-events-chart-widget', TopEventsChartWidget::class);
        Livewire::component('app.support.logger.widgets.top-users-chart-widget', TopUsersChartWidget::class);
    }
}
