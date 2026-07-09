<?php

namespace App\Jobs;

use App\Services\ProductDuplicationService;
use App\Support\Logger\SiteLogger;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Cache;

class DuplicateProductsJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * Таймаут задачи — 30 минут (для большого количества товаров).
     */
    public int $timeout = 1800;

    public function __construct(
        public int $sourceCityId,
        public int $targetCityId,
        public array $categoryIds,
        public int $userId,
    ) {}

    public function handle(ProductDuplicationService $service): void
    {
        try {
            $result = $service->duplicate(
                $this->sourceCityId,
                $this->targetCityId,
                $this->categoryIds,
                $this->userId,
            );

            SiteLogger::info('Дублирование продуктов завершено', [
                'source_city_id' => $this->sourceCityId,
                'target_city_id' => $this->targetCityId,
                'result' => $result,
            ]);
        } catch (\Throwable $e) {
            $cacheKey = ProductDuplicationService::cacheKey($this->userId);
            $current = Cache::get($cacheKey, []);

            Cache::put($cacheKey, array_merge($current, [
                'status' => 'failed',
                'error' => $e->getMessage(),
            ]), now()->addMinutes(10));

            SiteLogger::error('Дублирование продуктов ОШИБКА', [
                'source_city_id' => $this->sourceCityId,
                'target_city_id' => $this->targetCityId,
                'error' => $e->getMessage(),
            ]);

            throw $e;
        }
    }
}
