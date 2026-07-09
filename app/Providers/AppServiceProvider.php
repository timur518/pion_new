<?php

namespace App\Providers;

use App\Support\Logger\Widgets\ActivityOverviewWidget;
use App\Support\Logger\Widgets\ActivityTrendChartWidget;
use App\Support\Logger\Widgets\HighRiskActionsChartWidget;
use App\Support\Logger\Widgets\TopEventsChartWidget;
use App\Support\Logger\Widgets\TopUsersChartWidget;
use App\Support\Logger\SiteLogger;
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
        $this->configurePhpTempDirectory();

        Livewire::component('app.support.logger.widgets.activity-overview-widget', ActivityOverviewWidget::class);
        Livewire::component('app.support.logger.widgets.activity-trend-chart-widget', ActivityTrendChartWidget::class);
        Livewire::component('app.support.logger.widgets.high-risk-actions-chart-widget', HighRiskActionsChartWidget::class);
        Livewire::component('app.support.logger.widgets.top-events-chart-widget', TopEventsChartWidget::class);
        Livewire::component('app.support.logger.widgets.top-users-chart-widget', TopUsersChartWidget::class);
    }

    private function configurePhpTempDirectory(): void
    {
        $tempDir = storage_path('framework/php-tmp');

        if (!is_dir($tempDir) && !mkdir($tempDir, 0755, true) && !is_dir($tempDir)) {
            SiteLogger::error('Не удалось создать временную директорию PHP', ['path' => $tempDir]);
            return;
        }

        if (!is_writable($tempDir)) {
            SiteLogger::error('Временная директория PHP недоступна для записи', ['path' => $tempDir]);
            return;
        }

        ini_set('sys_temp_dir', $tempDir);
        putenv("TMPDIR={$tempDir}");
        putenv("TMP={$tempDir}");
        putenv("TEMP={$tempDir}");
    }
}
