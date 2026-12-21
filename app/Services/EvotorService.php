<?php

namespace App\Services;

use App\Enums\VatCode;
use App\Models\Order;
use App\Models\Store;
use App\Support\Logger\SiteLogger;
use Illuminate\Http\Client\Response as HttpResponse;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

/**
 * Сервис для интеграции с Эвотор (пробитие чеков)
 *
 * Используется для пробития чеков после успешной оплаты через Yandex Pay (Сплит),
 * т.к. Yandex Pay не имеет встроенного механизма фискализации (в отличие от ЮКассы).
 *
 * API документация: https://docs.evotor.ru/
 * Формат ФФД: 1.2 (приказ ФНС России от 14.09.2020 № ЕД-7-20/662@)
 */
class EvotorService
{
    private const API_BASE_URL = 'https://fiscalization.evotor.ru/possystem/v5';
    private const TOKEN_CACHE_TTL = 82800; // 23 часа (токен жив 24h)
    private const RECEIPT_CHECK_MAX_ATTEMPTS = 60;
    private const RECEIPT_CHECK_INTERVAL = 5; // 5 секунд

    /**
     * Получить авторизационный токен
     * Кешируется на 23 часа (токен действует 24h)
     *
     * @param Store $store
     * @return string|null
     */
    public function getAuthToken(Store $store): ?string
    {
        // Проверяем кеш сначала
        $cacheKey = "evotor_token_store_{$store->id}";
        $cachedToken = Cache::get($cacheKey);
        if ($cachedToken) {
            return $cachedToken;
        }

        // Если в БД уже есть токен и он был получен менее 24 часов назад, используем его
        if (!empty($store->evotor_token)) {
            Cache::put($cacheKey, $store->evotor_token, self::TOKEN_CACHE_TTL);
            return $store->evotor_token;
        }

        // Получаем новый токен
        return $this->requestNewToken($store);
    }

    /**
     * Запросить новый токен у API Evotor
     */
    private function requestNewToken(Store $store): ?string
    {
        if (empty($store->evotor_login) || empty($store->evotor_password)) {
            SiteLogger::error('Evotor: не настроены логин/пароль для получения токена', [
                'store_id' => $store->id,
            ]);
            return null;
        }

        try {
            $response = Http::withHeaders([
                'Content-Type' => 'application/json; charset=utf-8',
            ])->post(self::API_BASE_URL . '/getToken', [
                'login' => $store->evotor_login,
                'pass' => $store->evotor_password,
            ]);

            if ($response->successful()) {
                $data = $response->json();
                $token = $data['token'] ?? null;

                if ($token) {
                    // Сохраняем токен в БД
                    $store->update(['evotor_token' => $token]);

                    // Кешируем токен
                    $cacheKey = "evotor_token_store_{$store->id}";
                    Cache::put($cacheKey, $token, self::TOKEN_CACHE_TTL);

                    return $token;
                }
            }

            $error = $response->json();
            SiteLogger::error('Evotor: ошибка получения токена', [
                'store_id' => $store->id,
                'status' => $response->status(),
                'error' => $error['error'] ?? $error,
            ]);

            return null;

        } catch (\Exception $e) {
            SiteLogger::error('Evotor: исключение при получении токена', [
                'store_id' => $store->id,
                'error' => $e->getMessage(),
            ]);
            return null;
        }
    }

    /**
     * Сформировать данные чека для Evotor API
     */
    public function buildReceiptData(Order $order): array
    {
        $store = $order->store;
        $vatCode = $this->getVatCodeForEvotor($store->vat_code);

        /** @var array<int, array{name:string,price_kopecks:int,quantity:int,measure:int,sum_kopecks:int,payment_method:string,payment_object:int,vat:array{type:string}}> $productItems */
        $productItems = [];

        $hasPaidPrices = $order->items->isNotEmpty() && $order->items->every(fn ($item) => $item->paid_kopecks !== null);
        foreach ($order->items as $item) {
            $lines = $hasPaidPrices ? $item->paidUnits() : [[
                'quantity' => max(1, (int) $item->quantity),
                'unit_kopecks' => $this->toKopecks($item->price),
            ]];
            foreach ($lines as $line) {
                $quantity = $line['quantity'];
                $priceKopecks = $line['unit_kopecks'];

                $productItems[] = [
                    'name' => mb_substr($item->product_name, 0, 256),
                    'price_kopecks' => $priceKopecks,
                    'quantity' => $quantity,
                    'measure' => 0,
                    'sum_kopecks' => $priceKopecks * $quantity,
                    'payment_method' => 'full_payment',
                    'payment_object' => 1,
                    'vat' => ['type' => $vatCode],
                ];
            }
        }

        $deliveryKopecks = $this->toKopecks($order->delivery_cost);
        $targetProductTotalKopecks = max(0, $this->toKopecks($order->total) - max($deliveryKopecks, 0));
        if (! $hasPaidPrices) {
            $productItems = $this->alignProductItemsToTargetTotal($productItems, $targetProductTotalKopecks);
        }

        $items = array_map(fn (array $item): array => $this->formatReceiptItem($item), $productItems);

        if ($deliveryKopecks > 0) {
            $items[] = $this->formatReceiptItem([
                'name' => 'Доставка',
                'price_kopecks' => $deliveryKopecks,
                'quantity' => 1,
                'measure' => 0,
                'sum_kopecks' => $deliveryKopecks,
                'payment_method' => 'full_payment',
                'payment_object' => 4,
                'vat' => [
                    'type' => $vatCode,
                ],
            ]);
        }

        $receiptTotal = $this->formatAmount($targetProductTotalKopecks + $deliveryKopecks);

        $payments = [
            [
                'type' => 1,
                'sum' => $receiptTotal,
            ],
        ];

        return [
            'timestamp' => now()->format('d.m.Y H:i:s'),
            'external_id' => (string) $order->order_number,
            'service' => [
                'callback_url' => route('api.v1.evotor.webhook', [
                    'order_number' => $order->order_number,
                ]),
            ],
            'receipt' => [
                'client' => [
                    'email' => $order->user->email ?? $order->customer_email ?? '',
                    'phone' => $order->customer_phone ?? '',
                    'name' => $order->customer_name ?? $order->user->name ?? 'Клиент',
                ],
                'company' => [
                    'email' => $store->email ?? config('mail.from.address', 'noreply@pionflo.ru'),
                    'inn' => $store->inn ?? '',
                    'sno' => $store->sno ?: 'usn_income_outcome',
                    'payment_address' => config('app.url'),
                ],
                'cashier_inn' => $store->inn ?? '',
                'items' => $items,
                'payments' => $payments,
                'total' => $receiptTotal,
                'internet' => true,
                //'timezone' => 3, // Moscow
            ],
        ];
    }

    /**
     * @param array<int, array{name:string,price_kopecks:int,quantity:int,measure:int,sum_kopecks:int,payment_method:string,payment_object:int,vat:array{type:string}}> $items
     * @return array<int, array{name:string,price_kopecks:int,quantity:int,measure:int,sum_kopecks:int,payment_method:string,payment_object:int,vat:array{type:string}}>
     */
    private function alignProductItemsToTargetTotal(array $items, int $targetTotalKopecks): array
    {
        if ($items === []) {
            return $items;
        }

        $baseTotalKopecks = array_sum(array_column($items, 'sum_kopecks'));

        if ($baseTotalKopecks <= 0 || $baseTotalKopecks === $targetTotalKopecks) {
            return $items;
        }

        // Evotor permits a single price per line. Split multi-unit lines before
        // distributing a discount so every line remains valid to the kopeck.
        $units = [];
        foreach ($items as $item) {
            for ($unit = 0; $unit < $item['quantity']; $unit++) {
                $unitItem = $item;
                $unitItem['quantity'] = 1;
                $unitItem['sum_kopecks'] = $item['price_kopecks'];
                $units[] = $unitItem;
            }
        }

        $allocatedKopecks = 0;
        foreach ($units as $index => &$unit) {
            $weightedAmount = $targetTotalKopecks * $unit['sum_kopecks'];
            $unit['price_kopecks'] = intdiv($weightedAmount, $baseTotalKopecks);
            $unit['sum_kopecks'] = $unit['price_kopecks'];
            $unit['_remainder'] = $weightedAmount % $baseTotalKopecks;
            $unit['_index'] = $index;
            $allocatedKopecks += $unit['sum_kopecks'];
        }
        unset($unit);

        $remainingKopecks = $targetTotalKopecks - $allocatedKopecks;
        uasort($units, static fn (array $left, array $right): int => $right['_remainder'] <=> $left['_remainder']
            ?: $left['_index'] <=> $right['_index']);

        foreach ($units as &$unit) {
            if ($remainingKopecks-- <= 0) {
                break;
            }

            $unit['price_kopecks']++;
            $unit['sum_kopecks']++;
        }
        unset($unit);

        uasort($units, static fn (array $left, array $right): int => $left['_index'] <=> $right['_index']);

        return array_values(array_map(static function (array $unit): array {
            unset($unit['_remainder'], $unit['_index']);

            return $unit;
        }, $units));
    }

    private function toKopecks(mixed $amount): int
    {
        return (int) round((float) $amount * 100);
    }

    private function formatAmount(int $kopecks): float
    {
        return $kopecks / 100;
    }

    /**
     * @param array{name:string,price_kopecks:int,quantity:int,measure:int,sum_kopecks:int,payment_method:string,payment_object:int,vat:array{type:string}} $item
     * @return array{name:string,price:float,quantity:int,measure:int,sum:float,payment_method:string,payment_object:int,vat:array{type:string}}
     */
    private function formatReceiptItem(array $item): array
    {
        return [
            'name' => $item['name'],
            'price' => $this->formatAmount($item['price_kopecks']),
            'quantity' => $item['quantity'],
            'measure' => $item['measure'],
            'sum' => $this->formatAmount($item['sum_kopecks']),
            'payment_method' => $item['payment_method'],
            'payment_object' => $item['payment_object'],
            'vat' => $item['vat'],
        ];
    }

    /**
     * Преобразование VatCode enum в строку для Evotor API
     *
     * Маппинг между internal VAT codes (integer) и Evotor API codes (string):
     * 1  (NO_VAT)       → без НДС
     * 2  (VAT_0)        → vat0
     * 3  (VAT_10)       → vat10
     * 4  (VAT_20)       → vat20
     * 5  (VAT_10_110)   → vat110
     * 6  (VAT_20_120)   → vat120
     * 7  (VAT_5)        → vat5
     * 8  (VAT_7)        → vat7
     * 9  (VAT_5_105)    → vat105
     * 10 (VAT_7_107)    → vat107
     * 11 (VAT_22)       → vat22
     * 12 (VAT_22_122)   → vat122
     */
    private function getVatCodeForEvotor(?VatCode $vatCode): string
    {
        if (!$vatCode) {
            return 'vat20'; // По умолчанию 20%
        }

        return match ($vatCode) {
            VatCode::NO_VAT => 'none',      // Без НДС
            VatCode::VAT_0 => 'vat0',       // 0%
            VatCode::VAT_5 => 'vat5',       // 5%
            VatCode::VAT_7 => 'vat7',       // 7%
            VatCode::VAT_10 => 'vat10',     // 10%
            VatCode::VAT_20 => 'vat20',     // 20%
            VatCode::VAT_22 => 'vat22',     // 22%
            VatCode::VAT_5_105 => 'vat105', // 5/105
            VatCode::VAT_7_107 => 'vat107', // 7/107
            VatCode::VAT_10_110 => 'vat110', // 10/110
            VatCode::VAT_20_120 => 'vat120', // 20/120
            VatCode::VAT_22_122 => 'vat122', // 22/122
        };
    }

    /**
     * Рассчитать сумму НДС
     *
     * Для простых ставок (0%, 5%, 7%, 10%, 20%, 22%):
     *   НДС = (Сумма * Ставка) / (100 + Ставка)
     *
     * Для расчетных ставок (5/105, 7/107, 10/110, 20/120, 22/122):
     *   Используется коэффициент напрямую
     */
    private function calculateVat(float $amount, ?VatCode $vatCode): float
    {
        if (!$vatCode) {
            $vatCode = VatCode::VAT_20;
        }

        $rate = match ($vatCode) {
            VatCode::NO_VAT => 0,
            VatCode::VAT_0 => 0,
            VatCode::VAT_5 => 5,
            VatCode::VAT_7 => 7,
            VatCode::VAT_10 => 10,
            VatCode::VAT_20 => 20,
            VatCode::VAT_22 => 22,
            VatCode::VAT_5_105 => 5 / 105,
            VatCode::VAT_7_107 => 7 / 107,
            VatCode::VAT_10_110 => 10 / 110,
            VatCode::VAT_20_120 => 20 / 120,
            VatCode::VAT_22_122 => 22 / 122,
        };

        if ($rate === 0) {
            return 0;
        }

        // НДС = (Сумма * Ставка) / (100 + Ставка)
        return round(($amount * $rate) / (100 + $rate), 2);
    }

    /**
     * Пробить чек в Evotor
     *
     * @param Order $order
     * @param Store $store
     * @return array{success: bool, receipt_uuid?: string, receipt_id?: string, error?: string}
     */
    public function createReceipt(Order $order, Store $store): array
    {
        return $this->createDocument($order, $store, 'sell', '');
    }

    /**
     * Пробить чек возврата в Evotor
     *
     * @param Order $order
     * @param Store $store
     * @return array{success: bool, receipt_uuid?: string, receipt_id?: string, error?: string}
     */
    public function createRefundReceipt(Order $order, Store $store): array
    {
        return $this->createDocument($order, $store, 'sell_refund', '-refund');
    }

    /**
     * Создать документ в Evotor
     *
     * @param Order $order
     * @param Store $store
     * @param string $operation sell|sell_refund
     * @param string $externalIdSuffix
     * @return array{success: bool, receipt_uuid?: string, receipt_id?: string, error?: string}
     */
    private function createDocument(Order $order, Store $store, string $operation, string $externalIdSuffix): array
    {
        if (!$this->validateConfig($store)) {
            return [
                'success' => false,
                'error' => 'Evotor не настроен для этого магазина',
            ];
        }

        try {
            $token = $this->getAuthToken($store);
            if (!$token) {
                return [
                    'success' => false,
                    'error' => 'Не удалось получить токен Evotor',
                ];
            }

            $receiptData = $this->buildReceiptData($order);
            $receiptData['external_id'] = (string) $order->order_number . $externalIdSuffix;

            $response = Http::withBody(
                $this->encodeReceiptPayload($receiptData),
                'application/json; charset=utf-8'
            )->send(
                'POST',
                self::API_BASE_URL . '/' . $store->evotor_group_id . '/' . $operation . '?token=' . urlencode($token)
            );

            if ($response->successful()) {
                $data = $response->json();
                $uuid = $data['uuid'] ?? null;
                $id = $data['id'] ?? null;

                return [
                    'success' => true,
                    'receipt_uuid' => $uuid,
                    'receipt_id' => $id,
                ];
            }

            // Обработка ошибок
            if ($response->status() === 401) {
                // Токен истек - очищаем кеш и запрашиваем новый
                Cache::forget("evotor_token_store_{$store->id}");
                $store->update(['evotor_token' => null]);

                // Повторяем запрос с новым токеном
                return $this->createReceipt($order, $store);
            }

            $errorText = $this->logApiFailure(
                message: 'Evotor: ошибка при создании чека',
                order: $order,
                store: $store,
                response: $response,
                operation: $operation,
                externalId: $receiptData['external_id'] ?? null,
                requestPayload: [
                    'payment_address' => $receiptData['receipt']['company']['payment_address'] ?? null,
                    'client_phone' => $receiptData['receipt']['client']['phone'] ?? null,
                    'items_count' => count($receiptData['receipt']['items'] ?? []),
                    'total' => $receiptData['receipt']['total'] ?? null,
                ],
            );

            return [
                'success' => false,
                'error' => $errorText,
            ];

        } catch (\Exception $e) {
            SiteLogger::error('Evotor: исключение при создании чека', [
                'order_id' => $order->id,
                'error' => $e->getMessage(),
            ]);

            return [
                'success' => false,
                'error' => $e->getMessage(),
            ];
        }
    }

    private function encodeReceiptPayload(array $receiptData): string
    {
        $previousPrecision = ini_set('serialize_precision', '-1');

        try {
            return json_encode(
                $receiptData,
                JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR
            );
        } finally {
            if ($previousPrecision !== false) {
                ini_set('serialize_precision', $previousPrecision);
            }
        }
    }

    /**
     * Получить статус документа по UUID
     *
     * @param Store $store
     * @param string $uuid UUID документа
     * @return array|null {uuid, id, status, change_count, timestamp_ms, ...}
     */
    public function checkReceiptStatus(Store $store, string $uuid): ?array
    {
        try {
            $token = $this->getAuthToken($store);
            if (!$token) {
                SiteLogger::error('Evotor: не удалось получить токен для проверки статуса', [
                    'store_id' => $store->id,
                    'uuid' => $uuid,
                ]);
                return null;
            }

            $response = Http::withHeaders([
                'Token' => $token,
                'Content-Type' => 'application/json; charset=utf-8',
            ])->get(
                self::API_BASE_URL . '/' . $store->evotor_group_id . '/report/' . $uuid
            );

            if ($response->successful()) {
                return $response->json();
            }

            if ($response->status() === 401) {
                // Токен истек
                Cache::forget("evotor_token_store_{$store->id}");
                $store->update(['evotor_token' => null]);
                return $this->checkReceiptStatus($store, $uuid);
            }

            SiteLogger::error('Evotor: ошибка при проверке статуса документа', [
                'store_id' => $store->id,
                'uuid' => $uuid,
                'status' => $response->status(),
                'response_body' => $response->body(),
                'response_json' => $response->json(),
            ]);

            return null;

        } catch (\Exception $e) {
            SiteLogger::error('Evotor: исключение при проверке статуса', [
                'uuid' => $uuid,
                'error' => $e->getMessage(),
            ]);
            return null;
        }
    }

    /**
     * Проверить корректность конфигурации магазина
     */
    private function validateConfig(Store $store): bool
    {
        return !empty($store->evotor_enabled)
            && !empty($store->evotor_group_id)
            && !empty($store->evotor_login)
            && !empty($store->evotor_password);
    }

    private function logApiFailure(
        string $message,
        Order $order,
        Store $store,
        HttpResponse $response,
        string $operation,
        ?string $externalId = null,
        array $requestPayload = [],
    ): string {
        $responseBody = $response->body();
        $responseJson = $response->json();
        $errorText = data_get($responseJson, 'error.text')
            ?? data_get($responseJson, 'error.description')
            ?? data_get($responseJson, 'message')
            ?? data_get($responseJson, 'error')
            ?? 'Ошибка Evotor API';

        SiteLogger::error($message, [
            'order_id' => $order->id,
            'order_number' => $order->order_number,
            'store_id' => $store->id,
            'operation' => $operation,
            'external_id' => $externalId,
            'status' => $response->status(),
            'error_text' => $errorText,
            'response_body' => $responseBody,
            'response_json' => $responseJson,
            'request' => $requestPayload,
        ]);

        return $errorText;
    }
}
