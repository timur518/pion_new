<?php

namespace App\Console\Commands;

use App\Models\City;
use App\Services\YandexYmlService;
use Illuminate\Console\Command;

class GenerateYandexYml extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:generate-yandex-yml
                            {--city= : ID города для генерации (если не указан, генерируются все)}
                            {--clean : Удалить старые файлы перед генерацией}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Генерация YML-файлов для Яндекс.Маркета по городам';

    /**
     * Execute the console command.
     */
    public function handle(YandexYmlService $ymlService): int
    {
        $this->info('Начало генерации YML-файлов для Яндекс.Маркета...');

        // Удаляем старые файлы если указана опция
        if ($this->option('clean')) {
            $this->info('Удаление старых файлов...');
            $ymlService->cleanOldFeeds();
        }

        $cityId = $this->option('city');

        if ($cityId) {
            // Генерация для конкретного города
            $city = City::find($cityId);

            if (!$city) {
                $this->error("Город с ID {$cityId} не найден!");
                return Command::FAILURE;
            }

            if (!$city->is_active) {
                $this->error("Город {$city->name} неактивен!");
                return Command::FAILURE;
            }

            $this->info("Генерация файла для города: {$city->name}");

            if ($ymlService->generateCityFeed($city)) {
                $filename = $ymlService->getFilename($city);
                $this->info("✓ Файл {$filename} успешно создан");
                return Command::SUCCESS;
            } else {
                $this->error("✗ Ошибка при генерации файла для города {$city->name}");
                return Command::FAILURE;
            }
        } else {
            // Генерация для всех городов
            $results = $ymlService->generateAllCityFeeds();

            $successCount = 0;
            $failCount = 0;

            foreach ($results as $cityId => $success) {
                $city = City::find($cityId);
                if ($success) {
                    $successCount++;
                    $this->info("✓ {$city->name}");
                } else {
                    $failCount++;
                    $this->error("✗ {$city->name}");
                }
            }

            $this->newLine();
            $this->info("Генерация завершена!");
            $this->info("Успешно: {$successCount}");

            if ($failCount > 0) {
                $this->warn("Ошибок: {$failCount}");
            }

            // Показываем список файлов
            $this->newLine();
            $this->info('Доступные файлы для Яндекс.Маркета:');
            $feeds = $ymlService->getAvailableFeeds();

            foreach ($feeds as $feed) {
                $size = round($feed['size'] / 1024, 2);
                $date = date('Y-m-d H:i:s', $feed['updated_at']);
                $this->line("  📄 {$feed['filename']} ({$size} KB)");
                $this->line("     🔗 {$feed['full_url']}");
                $this->line("     🕐 Обновлен: {$date}");
                $this->newLine();
            }

            if ($failCount > 0) {
                $this->warn("Некоторые города пропущены (нет магазина или товаров). См. логи.");
            }

            return Command::SUCCESS;
        }
    }
}

