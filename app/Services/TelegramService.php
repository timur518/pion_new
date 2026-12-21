<?php

namespace App\Services;

use App\Enums\PaymentStatus;
use App\Enums\PaymentType;
use App\Models\Order;
use App\Models\Store;
use App\Models\OrderSetting;
use App\Models\User;
use App\Support\Logger\SiteLogger;
use Illuminate\Support\Facades\Http;

class TelegramService
{
    /**
     * 1. Проверить, включены ли уведомления
     *
     * @return bool
     */
    private function isNotificationsEnabled(): bool
    {
        $settings = OrderSetting::first();
        return $settings?->telegram_notifications_enabled ?? false;
    }

    /**
     * 2. Получить токен бота из настроек
     *
     * @return string|null
     */
    private function getBotToken(): ?string
    {
        $settings = OrderSetting::first();
        return $settings?->telegram_bot_token;
    }

    /**
     * 3. Отправить сообщение в Telegram
     *
     * @param string $chatId ID чата
     * @param string $message Текст сообщения
     * @param array|null $keyboard Inline клавиатура (опционально)
     * @return bool
     */
    public function sendMessage(string $chatId, string $message, ?array $keyboard = null): bool
    {
        $token = $this->getBotToken();

        if (!$token) {
            SiteLogger::warning('Telegram bot token не настроен');
            return false;
        }

        $url = 'https://my-nimb.ru/proxy/telegram.php';

        $data = [
            'token' => $token,
            'chat_id' => $chatId,
            'text' => $message,
            'parse_mode' => 'HTML',
        ];

        if ($keyboard) {
            $data['reply_markup'] = json_encode(['inline_keyboard' => $keyboard]);
        }

        try {
            $response = Http::post($url, $data);

            if ($response->successful() && $response->json('ok')) {
                return true;
            }

            SiteLogger::error('Ошибка отправки Telegram сообщения', [
                'chat_id' => $chatId,
                'error_code' => $response->json('error_code'),
                'description' => $response->json('description'),
            ]);

            return false;
        } catch (\Exception $e) {
            SiteLogger::error('Исключение при отправке Telegram сообщения', [
                'chat_id' => $chatId,
                'error' => $e->getMessage(),
            ]);

            return false;
        }
    }

    private function formatOrderBonuses(Order $order): string
    {
        $summary = app(BonusService::class)->orderSummary($order);
        $lines = array_map(static function (array $entry): string {
            $label = match ([$entry['operation'], $entry['status']]) {
                ['debit', 'pending'] => 'Зарезервировано к списанию',
                ['debit', 'approved'] => 'Списано',
                ['debit', 'cancelled'] => $entry['reversal_delta'] > 0 ? 'Возвращено' : 'Резерв снят',
                ['credit', 'pending'] => 'Ожидает начисления',
                ['credit', 'approved'] => 'Начислено',
                default => $entry['reversal_delta'] < 0 ? 'Отозвано' : 'Начисление отменено',
            };
            $points = $entry['reversal_delta'] ? abs($entry['reversal_delta']) : $entry['points'];

            return "{$label}: {$points} балл.";
        }, $summary);

        return $lines === [] ? '' : "\n🎁 <b>Бонусы</b>\n" . implode("\n", $lines);
    }

    /**
     * Форматировать сообщение о новом заказе
     *
     * @param Order $order
     * @return string
     */
    private function formatNewOrderMessage(Order $order): string
    {
        $paymentStatus = match ($order->payment_status) {
            PaymentStatus::SUCCEEDED->value => match ($order->payment_type) {
                PaymentType::YANDEX_PAY->value => '✅ Оплачен через Яндекс Пэй',
                PaymentType::ONLINE->value => '✅ Оплачен через Юкассу',
                default => '✅ Оплачен',
            },
            PaymentStatus::CANCELLED->value => '❌ Отменен',
            default => match ($order->payment_type) {
                PaymentType::YANDEX_PAY->value => '⏳ Ожидает оплаты через Яндекс Пэй',
                PaymentType::ONLINE->value => '⏳ Ожидает оплаты через Юкассу',
                default => '💵 Оплата при получении',
            },
        };

        return sprintf(
            "🔔 <b>Новый заказ #%s</b>\n\n" .
            "👤 <b>Заказчик:</b> %s\n" .
            "🏙 <b>Город:</b> %s\n" .
            "📍 <b>Адрес доставки:</b> %s\n" .
            "📅 <b>Дата доставки:</b> %s\n" .
            "⏰ <b>Время доставки:</b> %s\n" .
            "💳 <b>Статус оплаты:</b> %s\n" .
            "💰 <b>Сумма:</b> %s ₽",
            $order->order_number,
            $order->user?->name ?? 'Гость',
            $order->city?->name ?? 'Не указан',
            $order->delivery_address ?? 'Не указан',
            $order->delivery_date?->format('d.m.Y') ?? 'Не указана',
            $order->delivery_time ?? 'Не указано',
            $paymentStatus,
            number_format($order->total, 2, '.', ' ')
        ) . $this->formatOrderBonuses($order);
    }

    /**
     * Форматировать сообщение об отмене заказа
     *
     * @param Order $order
     * @return string
     */
    private function formatCancelledOrderMessage(Order $order): string
    {
        return sprintf(
            "❌ <b>Заказ #%s отменён</b>\n\n" .
            "👤 <b>Заказчик:</b> %s\n" .
            "📞 <b>Телефон:</b> %s\n" .
            "🏙 <b>Город:</b> %s\n" .
            "💰 <b>Сумма:</b> %s ₽",
            $order->order_number,
            $order->user?->name ?? 'Гость',
            $order->user?->phone ?? 'Не указан',
            $order->city?->name ?? 'Не указан',
            number_format($order->total, 2, '.', ' ')
        ) . $this->formatOrderBonuses($order);
    }

    /**
     * Форматировать сообщение о новом пользователе
     *
     * @param User $user
     * @return string
     */
    private function formatNewUserMessage(User $user): string
    {
        return sprintf(
            "👤 <b>Новая регистрация</b>\n\n" .
            "📝 <b>Имя:</b> %s\n" .
            "📧 <b>Email:</b> %s\n" .
            "📞 <b>Телефон:</b> %s\n",
            $user->name ?? 'Не указано',
            $user->email ?? 'Не указан',
            $user->phone ?? 'Не указан',
        );
    }

    /**
     * Отправить уведомление о новом заказе
     *
     * @param Order $order
     * @return bool
     */
    public function sendNewOrderNotification(Order $order): bool
    {
        // Проверяем, включены ли уведомления
        if (!$this->isNotificationsEnabled()) {
            return false;
        }

        // Получаем chat_id магазина через город
        $storeId = $order->store_id;
        $chatId = Store::find($storeId)->telegram_chat_id;

        if (!$chatId) {
            SiteLogger::warning('Telegram chat_id не найден для заказа', ['order_id' => $order->id]);
            return false;
        }

        // Формируем сообщение
        $message = $this->formatNewOrderMessage($order);

        // Формируем кнопку для просмотра заказа в админке
        $keyboard = [
            [
                [
                    'text' => '📋 Просмотреть заказ',
                    'url' => $this->getAdminOrderUrl($order),
                ],
            ],
        ];

        return $this->sendMessage($chatId, $message, $keyboard);
    }

    /**
     * Получить URL для просмотра заказа в админке
     *
     * @param Order $order
     * @return string
     */
    private function getAdminOrderUrl(Order $order): string
    {
        return url("/admin/orders/{$order->id}");
    }

    /**
     * Отправить уведомление о новой регистрации пользователя
     *
     * @param User $user
     * @return bool
     */
    public function sendNewUserRegistrationNotification(User $user): bool
    {
        // Проверяем, включены ли уведомления
        if (!$this->isNotificationsEnabled()) {
            return false;
        }

        // Получаем chat_ids из настроек (общие для всех уведомлений)
        $settings = OrderSetting::first();
        $chatIds = $settings?->telegram_chat_ids;

        if (!$chatIds) {
            SiteLogger::warning('Telegram chat_ids не настроены для уведомлений о регистрации');
            return false;
        }

        // Формируем сообщение
        $message = $this->formatNewUserMessage($user);

        // Отправляем во все чаты
        $chatIdsArray = array_map('trim', explode(',', $chatIds));
        $success = false;

        foreach ($chatIdsArray as $chatId) {
            if ($this->sendMessage($chatId, $message)) {
                $success = true;
            }
        }

        return $success;
    }

    /**
     * Отправить уведомление о создании заказа (до оплаты)
     *
     * @param Order $order
     * @return bool
     */
    public function sendOrderCreatedNotification(Order $order): bool
    {
        // Проверяем, включены ли уведомления
        if (!$this->isNotificationsEnabled()) {
            return false;
        }

        $chatId = $order->store?->telegram_chat_id;

        if (!$chatId) {
            SiteLogger::warning('Telegram chat_id не найден для уведомления о создании заказа', ['order_id' => $order->id]);
            return false;
        }

        $message = sprintf(
            "🛒 <b>Создан заказ клиента №%s.</b>\nОжидаем оплату.",
            $order->order_number
        ) . $this->formatOrderBonuses($order);

        $keyboard = [
            [
                [
                    'text' => '📋 Перейти к заказу',
                    'url' => $this->getAdminOrderUrl($order),
                ],
            ],
        ];

        return $this->sendMessage($chatId, $message, $keyboard);
    }

    /**
     * Отправить сводное уведомление о просроченных заказах магазину
     *
     * @param string $chatId Telegram chat ID магазина
     * @param \Illuminate\Support\Collection $orders Коллекция просроченных заказов
     * @return bool
     */
    public function sendOverdueOrdersNotification(string $chatId, $orders): bool
    {
        // Проверяем, включены ли уведомления
        if (!$this->isNotificationsEnabled()) {
            return false;
        }

        $count = $orders->count();
        $ordersList = $orders->map(fn ($order) => "  • #{$order->order_number}")->implode("\n");

        $message = sprintf(
            "☢️ <b>Просроченные заказы: %d</b>\n\n" .
            "Срок доставки вышел, но заказы не завершены!\n" .
            "Проверьте актуальное состояние статусов:\n\n%s",
            $count,
            $ordersList
        );

        $keyboard = [
            [
                [
                    'text' => '📋 Перейти к заказам',
                    'url' => url('/admin/orders'),
                ],
            ],
        ];

        return $this->sendMessage($chatId, $message, $keyboard);
    }

    /**
     * Отправить уведомление об отмене заказа (истёк срок оплаты)
     *
     * @param Order $order
     * @return bool
     */
    public function sendOrderCancelledNotification(Order $order): bool
    {
        // Проверяем, включены ли уведомления
        if (!$this->isNotificationsEnabled()) {
            return false;
        }

        // Получаем chat_id магазина через город
        $storeId = $order->store_id;
        $chatId = Store::find($storeId)->telegram_chat_id;

        if (!$chatId) {
            SiteLogger::warning('Telegram chat_id не найден для отменённого заказа', ['order_id' => $order->id]);
            return false;
        }

        // Формируем сообщение
        $message = $this->formatCancelledOrderMessage($order);

        // Формируем кнопку для просмотра заказа в админке
        $keyboard = [
            [
                [
                    'text' => '📋 Просмотреть заказ',
                    'url' => $this->getAdminOrderUrl($order),
                ],
            ],
        ];

        return $this->sendMessage($chatId, $message, $keyboard);
    }
}
