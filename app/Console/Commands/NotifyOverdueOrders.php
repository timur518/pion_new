<?php

namespace App\Console\Commands;

use App\Models\Order;
use App\Services\TelegramService;
use App\Support\Logger\SiteLogger;
use Illuminate\Console\Command;

class NotifyOverdueOrders extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'orders:notify-overdue';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Отправка Telegram-уведомлений о просроченных заказах';

    public function __construct(
        private readonly TelegramService $telegramService
    ) {
        parent::__construct();
    }

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $this->info('Поиск просроченных заказов...');

        $excludedStatuses = ['new', 'completed', 'cancelled'];

        $overdueOrders = Order::query()->withoutOfflineSales()
            ->whereNotIn('status', $excludedStatuses)
            ->whereNotNull('delivery_date')
            ->where(function ($query) {
                // Дата доставки уже прошла (вчера или раньше)
                $query->where('delivery_date', '<', now()->toDateString())
                    // Или дата доставки сегодня, но время доставки прошло
                    ->orWhere(function ($q) {
                        $q->where('delivery_date', now()->toDateString())
                            ->whereNotNull('delivery_time')
                            ->where('delivery_time', '!=', '');
                    });
            })
            ->with('store')
            ->get();

        // Для заказов с сегодняшней датой дополнительно проверяем время в PHP
        $overdueOrders = $overdueOrders->filter(function ($order) {
            // Если дата доставки уже прошла — однозначно просрочен
            if ($order->delivery_date->lt(now()->startOfDay())) {
                return true;
            }

            // Если дата сегодня — проверяем время
            if ($order->delivery_date->isToday() && $order->delivery_time) {
                // Извлекаем конечное время из строки вида "10:00 - 14:00" или "до 18:00"
                if (preg_match('/(\d{1,2}:\d{2})\s*$/', $order->delivery_time, $matches)) {
                    $endTime = $matches[1];
                    return now()->format('H:i') > $endTime;
                }
                // Если формат времени непонятен — не считаем просроченным
                return false;
            }

            // Дата сегодня, но время не указано — не считаем просроченным
            if ($order->delivery_date->isToday() && !$order->delivery_time) {
                return false;
            }

            return true;
        });

        if ($overdueOrders->isEmpty()) {
            $this->info('Просроченных заказов не найдено.');
            return Command::SUCCESS;
        }

        $this->info("Найдено {$overdueOrders->count()} просроченных заказов.");

        // Группируем по магазину и отправляем одно сводное уведомление на магазин
        $grouped = $overdueOrders->groupBy('store_id');

        $sentCount = 0;
        $errorCount = 0;

        foreach ($grouped as $storeId => $orders) {
            $chatId = $orders->first()->store?->telegram_chat_id;

            if (!$chatId) {
                $this->warn("  ⚠ Магазин #{$storeId} — нет Telegram chat_id");
                $errorCount++;
                continue;
            }

            try {
                if ($this->telegramService->sendOverdueOrdersNotification($chatId, $orders)) {
                    $sentCount++;
                    $this->line("  ✓ Магазин #{$storeId} — отправлено ({$orders->count()} заказов)");
                } else {
                    $errorCount++;
                    $this->warn("  ⚠ Магазин #{$storeId} — не удалось отправить");
                }
            } catch (\Exception $e) {
                $errorCount++;
                $this->error("  ✗ Магазин #{$storeId}: {$e->getMessage()}");
                SiteLogger::error('NotifyOverdueOrders error', [
                    'store_id' => $storeId,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        $this->info("Завершено. Отправлено уведомлений: {$sentCount}, ошибок: {$errorCount}");

        return Command::SUCCESS;
    }
}
