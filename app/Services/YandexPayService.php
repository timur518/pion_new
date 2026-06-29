<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Store;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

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
            // Товары передаём по полной цене, скидку — отдельным полем discounts
            // Yandex Pay требует: cart_total = items_sum - discounts_sum
            $cartItems = [];
            $itemsSum = 0;

            foreach ($order->items as $item) {
                $itemTotal = round((float) $item->price * $item->quantity, 2);
                $itemsSum += $itemTotal;

                $cartItems[] = [
                    'productId' => (string) $item->product_id,
                    'title' => mb_substr($item->product->name, 0, 256),
                    'quantity' => [
                        'count' => (string) $item->quantity,
                    ],
                    'total' => number_format($itemTotal, 2, '.', ''),
                ];
            }

            // Добавляем доставку как отдельный товар, если есть
            $deliveryCost = round((float) $order->delivery_cost, 2);
            if ($deliveryCost > 0) {
                $itemsSum += $deliveryCost;
                $cartItems[] = [
                    'productId' => 'delivery',
                    'title' => 'Доставка',
                    'quantity' => [
                        'count' => '1',
                    ],
                    'total' => number_format($deliveryCost, 2, '.', ''),
                ];
            }

            // Скидка (всегда передаём если есть, не только с промокодом)
            Log::info('Yandex Pay: debug order data', [
                'order_id' => $order->id,
                'order_discount_raw' => $order->discount,
                'order_discount_type' => gettype($order->discount),
                'order_discount_float' => (float) $order->discount,
                'order_promo_code' => $order->promo_code,
                'order_total' => $order->total,
                'order_subtotal' => $order->subtotal,
                'order_delivery_cost' => $order->delivery_cost,
                'items_sum' => $itemsSum,
            ]);
            $discountAmount = round((float) $order->discount, 2);
            $discountsSum = 0;
            $discounts = [];

            if ($discountAmount > 0) {
                $discountsSum = $discountAmount;
                $discountDescription = $order->promo_code
                    ? 'Промокод ' . $order->promo_code
                    : 'Скидка';
                $discountId = $order->promo_code
                    ? 'promo-' . $order->promo_code
                    : 'discount-' . $order->id;

                $discounts[] = [
                    'amount' => number_format($discountAmount, 2, '.', ''),
                    'description' => $discountDescription,
                    'discountId' => $discountId,
                ];
            }

            // cart_total = items_sum - discounts_sum (требование Yandex Pay)
            $cartTotal = round($itemsSum - $discountsSum, 2);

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

            if (!empty($discounts)) {
                $orderData['cart']['discounts'] = $discounts;
            }

            Log::info('Yandex Pay: sending orderData', [
                'order_id' => $order->id,
                'cart_total' => $orderData['cart']['total'],
                'cart_discounts' => $orderData['cart']['discounts'] ?? 'NOT SET',
                'cart_items_count' => count($orderData['cart']['items']),
            ]);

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
            Log::error('Yandex Pay createPayment: ошибка API', [
                'order_id' => $order->id,
                'status' => $response->status(),
                'response' => $errorBody,
            ]);

            return [
                'success' => false,
                'error' => $errorBody['reasonCode'] ?? $errorBody['message'] ?? 'Ошибка Yandex Pay API',
            ];

        } catch (\Exception $e) {
            Log::error('Yandex Pay createPayment error', [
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
            Log::error('Yandex Pay getOrder error', [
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
            Log::error('Yandex Pay cancelOrder error', [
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
            Log::error('Yandex Pay refundOrder error', [
                'order_id' => $orderId,
                'error' => $e->getMessage(),
            ]);
            return false;
        }
    }

    /**
     * Парсинг webhook уведомления от Yandex Pay
     *
     * @param array $payload Данные вебхука
     * @return array{event: string, order_id: string|null, payment_status: string|null, operation: array|null}|null
     */
    public function parseWebhookNotification(array $payload): ?array
    {
        try {
            $event = $payload['event'] ?? null;

            if (!$event) {
                Log::error('Yandex Pay webhook: отсутствует поле event');
                return null;
            }

            return [
                'event' => $event,
                'order_id' => $payload['order']['orderId'] ?? null,
                'payment_status' => $payload['order']['paymentStatus'] ?? null,
                'delivery_status' => $payload['order']['deliveryStatus'] ?? null,
                'operation' => $payload['operation'] ?? null,
                'merchant_id' => $payload['merchantId'] ?? null,
            ];
        } catch (\Exception $e) {
            Log::error('Yandex Pay webhook parse error', [
                'error' => $e->getMessage(),
            ]);
            return null;
        }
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
