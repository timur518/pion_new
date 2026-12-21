<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Store;
use App\Support\Logger\SiteLogger;
use Illuminate\Support\Facades\Http;

class YandexPayService
{
    private const PRODUCTION_URL = 'https://pay.yandex.ru/api/merchant/v1';
    private const SANDBOX_URL = 'https://sandbox.pay.yandex.ru/api/merchant/v1';

    /**
     * Создать заказ в Yandex Pay и получить ссылку на оплату
     *
     * @param Order $order
     * @param Store $store
     * @param string|null $authToken Токен авторизации для гостевых заказов
     * @param array $availablePaymentMethods Доступные методы оплаты (SPLIT, CARD)
     * @return array{success: bool, payment_url?: string, yandex_pay_order_id?: string, error?: string}
     */
    public function createPayment(
        Order $order,
        Store $store,
        ?string $authToken = null,
        array $availablePaymentMethods = ['SPLIT']
    ): array {
        try {
            // Формируем корзину для Yandex Pay
            // Yandex Pay /v1/orders не поддерживает discounts на уровне корзины,
            // поэтому скидку распределяем пропорционально по товарам
            $cartItems = [];
            $discount = round((float) $order->discount, 2);
            $subtotal = 0;
            $discountApplied = 0;
            $itemsCount = $order->items->count();

            // Считаем общую сумму товаров для пропорционального распределения скидки
            $totalSubtotal = 0;
            foreach ($order->items as $item) {
                $totalSubtotal += round((float) $item->price * $item->quantity, 2);
            }

            foreach ($order->items as $index => $item) {
                $itemTotal = round((float) $item->price * $item->quantity, 2);

                // Пропорциональное распределение скидки по товарам
                $itemDiscount = 0;
                if ($discount > 0 && $totalSubtotal > 0) {
                    if ($index === $itemsCount - 1) {
                        // Последний товар получает остаток скидки (избегаем ошибок округления)
                        $itemDiscount = $discount - $discountApplied;
                    } else {
                        $itemDiscount = round(($itemTotal / $totalSubtotal) * $discount, 2);
                        $discountApplied += $itemDiscount;
                    }
                }

                $itemTotalWithDiscount = $item->paid_kopecks === null ? $itemTotal - $itemDiscount : $item->paid_kopecks / 100;
                $subtotal += $itemTotalWithDiscount;

                $cartItems[] = [
                    'productId' => (string) $item->product_id,
                    'title' => mb_substr($item->product_name, 0, 256),
                    'quantity' => [
                        'count' => (string) $item->quantity,
                    ],
                    'total' => number_format($itemTotalWithDiscount, 2, '.', ''),
                ];
            }

            // Добавляем доставку как отдельный товар, если есть
            $deliveryCost = round((float) $order->delivery_cost, 2);
            if ($deliveryCost > 0) {
                $subtotal += $deliveryCost;
                $cartItems[] = [
                    'productId' => 'delivery',
                    'title' => 'Доставка',
                    'quantity' => [
                        'count' => '1',
                    ],
                    'total' => number_format($deliveryCost, 2, '.', ''),
                ];
            }

            // cart_total = items_sum (скидка уже учтена в ценах товаров)
            $cartTotal = $subtotal;

            // Формируем redirect URLs
            $successUrl = config('app.url') . '?order_success=' . $order->id;
            $errorUrl = config('app.url') . '?order_error=' . $order->id;

            if ($authToken) {
                $successUrl .= '&auth_token=' . urlencode($authToken);
                $errorUrl .= '&auth_token=' . urlencode($authToken);
            }

            // Формируем данные заказа
            $orderData = [
                'orderId' => $order->order_number,
                'merchantId' => $store->yandex_pay_merchant_id,
                'currencyCode' => 'RUB',
                'cart' => [
                    'items' => $cartItems,
                    'total' => [
                        'amount' => number_format($cartTotal, 2, '.', ''),
                    ],
                ],
                'redirectUrls' => [
                    'onSuccess' => $successUrl,
                    'onError' => $errorUrl,
                ],
                'availablePaymentMethods' => $availablePaymentMethods,
                'ttl' => 1800, // 30 минут
            ];

            $baseUrl = $this->getBaseUrl();

            $response = Http::withHeaders([
                'Authorization' => 'Api-Key ' . $store->yandex_pay_api_key,
                'Content-Type' => 'application/json',
            ])->post($baseUrl . '/orders', $orderData);

            if ($response->successful()) {
                $data = $response->json('data');

                return [
                    'success' => true,
                    'payment_url' => $data['paymentUrl'],
                ];
            }

            $errorBody = $response->json();
            SiteLogger::error('Yandex Pay createPayment: ошибка API', [
                'order_id' => $order->id,
                'status' => $response->status(),
                'response' => $errorBody,
            ]);

            return [
                'success' => false,
                'error' => $errorBody['reasonCode'] ?? $errorBody['message'] ?? 'Ошибка Yandex Pay API',
            ];

        } catch (\Exception $e) {
            SiteLogger::error('Yandex Pay createPayment error', [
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
     * Получить информацию о заказе в Yandex Pay
     */
    public function getOrder(string $orderId, Store $store): ?array
    {
        try {
            $baseUrl = $this->getBaseUrl();

            $response = Http::withHeaders([
                'Authorization' => 'Api-Key ' . $store->yandex_pay_api_key,
            ])->get($baseUrl . '/orders/' . $orderId);

            if ($response->successful()) {
                return $response->json('data');
            }

            return null;
        } catch (\Exception $e) {
            SiteLogger::error('Yandex Pay getOrder error', [
                'order_id' => $orderId,
                'error' => $e->getMessage(),
            ]);
            return null;
        }
    }

    /**
     * Отменить заказ в Yandex Pay
     */
    public function cancelOrder(string $orderId, Store $store, string $reason = 'Отмена заказа'): bool
    {
        try {
            $baseUrl = $this->getBaseUrl();

            $response = Http::withHeaders([
                'Authorization' => 'Api-Key ' . $store->yandex_pay_api_key,
                'Content-Type' => 'application/json',
            ])->post($baseUrl . '/orders/' . $orderId . '/cancel', [
                'reason' => $reason,
            ]);

            return $response->successful();
        } catch (\Exception $e) {
            SiteLogger::error('Yandex Pay cancelOrder error', [
                'order_id' => $orderId,
                'error' => $e->getMessage(),
            ]);
            return false;
        }
    }

    /**
     * Возврат платежа через Yandex Pay
     */
    public function refundOrder(string $orderId, Store $store, string $amount, string $externalOperationId): bool
    {
        try {
            $baseUrl = $this->getBaseUrl();

            $response = Http::withHeaders([
                'Authorization' => 'Api-Key ' . $store->yandex_pay_api_key,
                'Content-Type' => 'application/json',
            ])->post($baseUrl . '/orders/' . $orderId . '/refund', [
                'refundAmount' => $amount,
                'externalOperationId' => $externalOperationId,
                'currencyCode' => 'RUB',
            ]);

            return $response->successful();
        } catch (\Exception $e) {
            SiteLogger::error('Yandex Pay refundOrder error', [
                'order_id' => $orderId,
                'error' => $e->getMessage(),
            ]);
            return false;
        }
    }

    /**
     * Парсинг webhook уведомления от Yandex Pay.
     *
     * Поддерживает:
     * - JSON body
     * - JWT/JWS compact serialization в raw body
     *
     * @param array|string $payload Данные вебхука
     * @return array{event: string, order_id: string|null, payment_status: string|null, delivery_status: string|null, operation: array|null, merchant_id: string|null}|null
     */
    public function parseWebhookNotification(array|string $payload): ?array
    {
        try {
            if (is_string($payload)) {
                $payload = $this->decodeWebhookPayload($payload);

                if (!$payload) {
                    SiteLogger::error('Yandex Pay webhook: не удалось декодировать raw payload');
                    return null;
                }
            }

            $event = $payload['event'] ?? null;

            if (!$event) {
                SiteLogger::error('Yandex Pay webhook: отсутствует поле event');
                return null;
            }

            return [
                'event' => $event,
                'order_id' => $payload['order']['orderId'] ?? $payload['operation']['orderId'] ?? null,
                'payment_status' => $payload['order']['paymentStatus'] ?? null,
                'delivery_status' => $payload['order']['deliveryStatus'] ?? null,
                'operation' => $payload['operation'] ?? null,
                'merchant_id' => $payload['merchantId'] ?? null,
            ];
        } catch (\Exception $e) {
            SiteLogger::error('Yandex Pay webhook parse error', [
                'error' => $e->getMessage(),
            ]);
            return null;
        }
    }

    /**
     * Декодирует raw payload webhook'а Yandex Pay.
     *
     * @param string $rawBody JSON или JWT/JWS compact serialization
     * @return array<string, mixed>|null
     */
    private function decodeWebhookPayload(string $rawBody): ?array
    {
        $rawBody = trim($rawBody);

        if ($rawBody === '') {
            return null;
        }

        if (str_starts_with($rawBody, '{') || str_starts_with($rawBody, '[')) {
            $decoded = json_decode($rawBody, true);

            return is_array($decoded) ? $decoded : null;
        }

        $parts = explode('.', $rawBody);
        if (count($parts) < 2) {
            return null;
        }

        $payloadPart = $parts[1];
        $decoded = json_decode($this->base64UrlDecode($payloadPart), true);

        return is_array($decoded) ? $decoded : null;
    }

    /**
     * Base64 URL decode helper.
     */
    private function base64UrlDecode(string $value): string
    {
        $remainder = strlen($value) % 4;
        if ($remainder !== 0) {
            $value .= str_repeat('=', 4 - $remainder);
        }

        return (string) base64_decode(strtr($value, '-_', '+/'), true);
    }

    /**
     * Получить базовый URL API в зависимости от окружения
     */
    private function getBaseUrl(): string
    {
        return config('app.env') === 'production'
            ? self::PRODUCTION_URL
            : self::SANDBOX_URL;
    }
}
