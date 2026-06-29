<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Store;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Сервис для интеграции с Эвотор (пробитие чеков)
 *
 * Используется для пробития чеков после успешной оплаты через Yandex Pay (Сплит),
 * т.к. Yandex Pay не имеет встроенного механизма фискализации (в отличие от ЮКассы).
 *
 * API документация: https://docs.evotor.ru/
 */
class EvotorService
{
    private const API_BASE_URL = 'https://api.evotor.ru';

    /**
     * Пробить чек прихода после успешной оплаты
     *
     * @param Order $order Заказ
     * @param Store $store Магазин с настройками Эвотор
     * @return array{success: bool, receipt_id?: string, error?: string}
     */
    public function createReceipt(Order $order, Store $store): array
    {
        if (empty($store->evotor_token) || empty($store->evotor_group_id)) {
            Log::warning('Эвотор: не настроены данные для пробития чеков', [
                'order_id' => $order->id,
                'store_id' => $store->id,
            ]);

            return [
                'success' => false,
                'error' => 'Не настроены данные Эвотор',
            ];
        }

        // TODO: Реализовать создание чека через Эвотор API
        // Документация: https://docs.evotor.ru/
        //
        // Примерный алгоритм:
        // 1. Сформировать данные чека (позиции, суммы, НДС)
        // 2. POST запрос на /api/v1/inventories/stores/{storeUuid}/documents
        // 3. Обработать ответ и сохранить ID чека
        //
        // Параметры для API:
        // - store->evotor_group_id — Идентификатор группы ККТ
        // - store->evotor_token — Токен доступа API кассы

        Log::info('Эвотор: заготовка вызвана (пробитие чека не реализовано)', [
            'order_id' => $order->id,
            'order_number' => $order->order_number,
            'total' => $order->total,
        ]);

        return [
            'success' => false,
            'error' => 'Функционал пробития чеков через Эвотор пока не реализован',
        ];
    }
}
