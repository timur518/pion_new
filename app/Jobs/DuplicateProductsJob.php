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

    public int $tries = 1;

    public bool $failOnTimeout = true;

    public ?string $lockOwner = null;

    public function __construct(
        public int $sourceCityId,
        public int|array $targetCityId,
        public array $categoryIds,
        public int $userId,
        ?string $lockOwner = null,
    ) {
        $this->lockOwner = $lockOwner;
    }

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
            $this->markFailed($e);

            SiteLogger::error('Дублирование продуктов ОШИБКА', [
                'source_city_id' => $this->sourceCityId,
                'target_city_id' => $this->targetCityId,
                'error' => $e->getMessage(),
            ]);

            throw $e;
        } finally {
            $this->releaseLaunchLock();
        }
    }

    public function failed(?\Throwable $exception): void
    {
        $this->markFailed($exception);
        $this->releaseLaunchLock();
    }

    private function markFailed(?\Throwable $exception): void
    {
        $key = ProductDuplicationService::cacheKey($this->userId);
        $current = Cache::get($key, []);
        if ($this->lockOwner !== null && ($current['run_id'] ?? null) !== $this->lockOwner) {
            return;
        }

        Cache::put($key, array_merge($current, [
            'status' => 'failed',
            'error' => $exception?->getMessage() ?? 'Задача прервана. Повторите запуск: готовые копии будут пропущены.',
        ]), now()->addMinutes(10));
    }

    private function releaseLaunchLock(): void
    {
        if ($this->lockOwner !== null) {
            Cache::restoreLock(ProductDuplicationService::lockKey($this->userId), $this->lockOwner)->release();
        }
    }
}
