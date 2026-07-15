<?php

namespace App\Console\Commands;

use App\Mail\OrderPaymentCancelledMail;
use App\Models\Order;
use App\Services\EmailService;
use App\Services\TelegramService;
use App\Services\YandexPayService;
use App\Services\YooKassaService;
use App\Support\Logger\SiteLogger;
use Illuminate\Console\Command;

class CancelExpiredPayments extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'payments:cancel-expired {--minutes=30 : Количество минут для истечения срока платежа}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Отмена неоплаченных заказов с онлайн-оплатой после истечения срока';

    public function __construct(
        private readonly YooKassaService $yooKassaService,
        private readonly YandexPayService $yandexPayService,
        private readonly TelegramService $telegramService,
        //private readonly EmailService $emailService
    ) {
        parent::__construct();
    }

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $minutes = (int) $this->option('minutes');
        $expiredAt = now()->subMinutes($minutes);

        $this->info("Поиск неоплаченных заказов старше {$minutes} минут...");

        // Находим заказы с онлайн-оплатой (YooKassa или Яндекс Пей) в статусе pending, созданные более X минут назад
        $expiredOrders = Order::whereIn('payment_type', ['online', 'yandex_pay'])
            ->where('payment_status', 'pending')
            ->where('created_at', '<', $expiredAt)
            ->with('store')
            ->get();

        if ($expiredOrders->isEmpty()) {
            $this->info('Просроченных заказов не найдено.');
            return Command::SUCCESS;
        }

        $this->info("Найдено {$expiredOrders->count()} просроченных заказов.");

        $cancelledCount = 0;
        $errorCount = 0;

        foreach ($expiredOrders as $order) {
            try {
                $this->processExpiredOrder($order);
                $cancelledCount++;
                $this->line("  ✓ Заказ #{$order->order_number} отменён");
            } catch (\Exception $e) {
                $errorCount++;
                $this->error("  ✗ Ошибка при отмене заказа #{$order->order_number}: {$e->getMessage()}");
                SiteLogger::error('CancelExpiredPayments error', [
                    'order_id' => $order->id,
                    'order_number' => $order->order_number,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        $this->info("Завершено. Отменено: {$cancelledCount}, ошибок: {$errorCount}");

        return Command::SUCCESS;
    }

    /**
     * Обработка просроченного заказа
     */
    private function processExpiredOrder(Order $order): void
    {
        // Отменяем платёж во внешней системе в зависимости от типа оплаты
        if ($order->store) {
            if ($order->payment_type === 'yandex_pay') {
                $this->yandexPayService->cancelOrder($order->order_number, $order->store, 'Истёк срок оплаты');
            } elseif ($order->payment_id) {
                $this->yooKassaService->cancelPayment($order->payment_id, $order->store);
            }
        }

        // Обновляем статусы заказа
        $order->update([
            'status' => 'cancelled',
            'payment_status' => 'cancelled',
        ]);

        SiteLogger::info('Заказ отменен из-за истечения срока оплаты', [
            'order_id' => $order->id,
            'order_number' => $order->order_number,
            'payment_id' => $order->payment_id,
        ]);

        // Отправляем Telegram уведомление магазину об отмене заказа
        $this->telegramService->sendOrderCancelledNotification($order);

        // Отправляем email уведомление клиенту об отмене заказа из-за неоплаты
//        $order->load(['items', 'user']);
//        if ($order->user && $order->user->email) {
//            $this->emailService->send($order->user->email, new OrderPaymentCancelledMail($order));
//        }
    }
}
