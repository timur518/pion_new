<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Store;
use App\Support\Logger\SiteLogger;
use YooKassa\Client;
use YooKassa\Model\Payment\PaymentInterface;
use YooKassa\Model\Notification\NotificationFactory;
use YooKassa\Model\Notification\NotificationEventType;

class YooKassaService
{
    /**
     * Создать платеж в YooKassa
     *
     * @param Order $order
     * @param Store $store
     * @param string|null $authToken Токен авторизации для гостевых заказов
     * @return array{success: bool, payment_id?: string, payment_url?: string, error?: string}
     */
    public function createPayment(Order $order, Store $store, ?string $authToken = null): array
    {
        try {
            $client = $this->getClient($store);

            // Формируем данные чека для 54-ФЗ
            $receiptItems = [];

            // Рассчитываем subtotal (сумма товаров без доставки)
            $subtotal = 0;
            foreach ($order->items as $item) {
                $subtotal += $item->price * $item->quantity;
            }

            // Если есть скидка, распределяем её пропорционально на товары
            $discountApplied = 0;
            $itemsCount = $order->items->count();

            foreach ($order->items as $index => $item) {
                if ($item->paid_kopecks !== null) {
                    foreach ($item->paidUnits() as $line) {
                        $receiptItems[] = [
                            'description' => mb_substr($item->product_name, 0, 128),
                            'quantity' => (string) $line['quantity'],
                            'amount' => ['value' => number_format($line['unit_kopecks'] / 100, 2, '.', ''), 'currency' => 'RUB'],
                            'vat_code' => $store->vat_code?->value ?? 1,
                            'payment_mode' => 'full_payment',
                            'payment_subject' => 'commodity',
                        ];
                    }

                    continue;
                }

                $itemTotal = $item->price * $item->quantity;

                // Рассчитываем скидку для этого товара пропорционально его стоимости
                $itemDiscount = 0;
                if ($order->discount > 0 && $subtotal > 0) {
                    if ($index === $itemsCount - 1) {
                        // Для последнего товара берем остаток скидки (чтобы избежать ошибок округления)
                        $itemDiscount = $order->discount - $discountApplied;
                    } else {
                        // Пропорциональная скидка
                        $itemDiscount = round(($itemTotal / $subtotal) * $order->discount, 2);
                        $discountApplied += $itemDiscount;
                    }
                }

                // Цена товара с учетом скидки
                $itemTotalWithDiscount = $itemTotal - $itemDiscount;
                $pricePerUnit = $itemTotalWithDiscount / $item->quantity;

                // Формируем название с информацией о скидке
                $description = $item->product->name;
                if ($itemDiscount > 0 && $order->promo_code) {
                    $description .= ' (скидка по промокоду ' . $order->promo_code . ')';
                }

                $receiptItems[] = [
                    'description' => mb_substr($description, 0, 128),
                    'quantity' => (string) $item->quantity,
                    'amount' => [
                        'value' => number_format($pricePerUnit, 2, '.', ''),
                        'currency' => 'RUB',
                    ],
                    'vat_code' => $store->vat_code?->value ?? 1, // NO_VAT по умолчанию
                    'payment_mode' => 'full_payment',
                    'payment_subject' => 'commodity',
                ];
            }

            // Добавляем доставку в чек, если есть
            if ($order->delivery_cost > 0) {
                $receiptItems[] = [
                    'description' => 'Доставка',
                    'quantity' => '1',
                    'amount' => [
                        'value' => number_format($order->delivery_cost, 2, '.', ''),
                        'currency' => 'RUB',
                    ],
                    'vat_code' => $store->vat_code?->value ?? 1,
                    'payment_mode' => 'full_payment',
                    'payment_subject' => 'service',
                ];
            }

            // Формируем return_url с параметром order_success
            $returnUrl = config('app.url') . '?order_success=' . $order->id;

            // Если есть токен авторизации (гостевой заказ) — добавляем в URL
            if ($authToken) {
                $returnUrl .= '&auth_token=' . urlencode($authToken);
            }

            // Создаем платеж
            $payment = $client->createPayment(
                [
                    'amount' => [
                        'value' => number_format($order->total, 2, '.', ''),
                        'currency' => 'RUB',
                    ],
                    'capture' => true,
                    'confirmation' => [
                        'type' => 'redirect',
                        'return_url' => $returnUrl,
                    ],
                    'description' => "Заказ №{$order->order_number}",
                    'metadata' => [
                        'order_id' => $order->id,
                        'order_number' => $order->order_number,
                    ],
                    'receipt' => [
                        'customer' => [
                            'phone' => $this->formatPhone($order->customer_phone),
                        ],
                        'items' => $receiptItems,
                    ],
                ],
                $this->generateIdempotencyKey($order)
            );

            return [
                'success' => true,
                'payment_id' => $payment->getId(),
                'payment_url' => $payment->getConfirmation()->getConfirmationUrl(),
            ];

        } catch (\Exception $e) {
            SiteLogger::error('YooKassa createPayment error', [
                'order_id' => $order->id,
                'error' => $e->getMessage(),
            ]);

            return [
                'success' => false,
                'error' => $e->getMessage(),
            ];
        }
    }

    /**
     * Получить информацию о платеже
     */
    public function getPayment(string $paymentId, Store $store): ?PaymentInterface
    {
        try {
            $client = $this->getClient($store);
            return $client->getPaymentInfo($paymentId);
        } catch (\Exception $e) {
            SiteLogger::error('YooKassa getPayment error', [
                'payment_id' => $paymentId,
                'error' => $e->getMessage(),
            ]);
            return null;
        }
    }

    public function getRefund(string $refundId, Store $store): ?\YooKassa\Request\Refunds\RefundResponse
    {
        try {
            return $this->getClient($store)->getRefundInfo($refundId);
        } catch (\Exception $exception) {
            SiteLogger::error('YooKassa getRefund error', ['error' => $exception->getMessage()]);

            return null;
        }
    }

    /**
     * Отменить платеж
     */
    public function cancelPayment(string $paymentId, Store $store): bool
    {
        try {
            $client = $this->getClient($store);
            $payment = $client->getPaymentInfo($paymentId);

            // Можно отменить только платежи в статусе pending или waiting_for_capture
            if ($payment->getStatus() === 'pending' || $payment->getStatus() === 'waiting_for_capture') {
                $client->cancelPayment($paymentId);
                return true;
            }

            return false;
        } catch (\Exception $e) {
            // Платёж не найден или уже отменён — штатная ситуация, не ошибка
            if (str_contains($e->getMessage(), "Payment doesn't exist") || str_contains($e->getMessage(), 'invalid_request')) {
                SiteLogger::warning('YooKassa cancelPayment: платёж не найден или уже отменён', [
                    'payment_id' => $paymentId,
                ]);
            } else {
                SiteLogger::error('YooKassa cancelPayment error', [
                    'payment_id' => $paymentId,
                    'error' => $e->getMessage(),
                ]);
            }
            return false;
        }
    }

    /**
     * Обработать webhook уведомление от YooKassa
     *
     * @param string $requestBody
     * @return array{event: string, payment_id: string, order_id: int|null, status: string}|null
     */
    public function parseWebhookNotification(string $requestBody): ?array
    {
        try {
            $factory = new NotificationFactory();
            $notification = $factory->factory(json_decode($requestBody, true));

            $payment = $notification->getObject();
            if ($notification->getEvent() === 'refund.succeeded') {
                return [
                    'event' => 'refund.succeeded',
                    'payment_id' => $payment->getPaymentId(),
                    'order_id' => null,
                    'status' => $payment->getStatus(),
                    'refund_id' => $payment->getId(),
                ];
            }

            $metadata = $payment->getMetadata();

            return [
                'event' => $notification->getEvent(),
                'payment_id' => $payment->getId(),
                'order_id' => $metadata?->order_id ?? null,
                'status' => $payment->getStatus(),
            ];
        } catch (\Exception $e) {
            SiteLogger::error('YooKassa webhook parse error', [
                'error' => $e->getMessage(),
            ]);
            return null;
        }
    }


    /**
     * Получить клиент YooKassa с настройками магазина
     */
    private function getClient(Store $store): Client
    {
        $client = new Client();
        $client->setAuth($store->yookassa_shop_id, $store->yookassa_secret_key);
        return $client;
    }

    /**
     * Генерация ключа идемпотентности для предотвращения дублирования платежей
     */
    private function generateIdempotencyKey(Order $order): string
    {
        return 'order_' . $order->order_number . '_' . $order->id;
    }

    /**
     * Форматирование телефона для YooKassa (только цифры, начиная с 7)
     */
    private function formatPhone(string $phone): string
    {
        // Убираем все кроме цифр
        $phone = preg_replace('/[^0-9]/', '', $phone);

        // Если начинается с 8, заменяем на 7
        if (strlen($phone) === 11 && str_starts_with($phone, '8')) {
            $phone = '7' . substr($phone, 1);
        }

        // Если 10 цифр (без кода страны), добавляем 7
        if (strlen($phone) === 10) {
            $phone = '7' . $phone;
        }

        return $phone;
    }
}
