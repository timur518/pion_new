<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Order\StoreOrderRequest;
use App\Http\Resources\OrderResource;
use App\Jobs\EvotorReceiptCheckJob;
use App\Mail\NewOrderMail;
use App\Mail\OrderPaymentCancelledMail;
use App\Models\Order;
use App\Models\Product;
use App\Models\Store;
use App\Models\User;
use App\Services\DeliveryPeriodAvailability;
use App\Services\DeliveryService;
use App\Services\EmailService;
use App\Services\EvotorService;
use App\Services\GuestRegistrationService;
use App\Services\PriceModifierService;
use App\Services\PromoCodeService;
use App\Services\TelegramService;
use App\Services\YandexPayService;
use App\Services\YooKassaService;
use App\Support\Logger\SiteLogger;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class OrderController extends Controller
{
    public function __construct(
        private PromoCodeService $promoCodeService,
        private TelegramService $telegramService,
        private DeliveryService $deliveryService,
        private PriceModifierService $priceModifier,
        private YooKassaService $yooKassaService,
        private YandexPayService $yandexPayService,
        private GuestRegistrationService $guestRegistrationService,
        private EmailService $emailService,
        private EvotorService $evotorService,
        private \App\Services\BonusService $bonuses,
    ) {}

    /**
     * Получить список заказов текущего пользователя
     */
    public function index(Request $request): JsonResponse
    {
        $orders = $request->user()
            ->orders()
            ->with(['items.product.images', 'city', 'user', 'store', 'bonusTransactions'])
            ->orderBy('created_at', 'desc')
            ->get();

        return response()->json([
            'orders' => OrderResource::collection($orders),
        ])->header('Cache-Control', 'private, no-store');
    }

    /**
     * Получить подробную информацию о заказе
     */
    public function show(Request $request, Order $order): JsonResponse
    {
        // Проверяем, что заказ принадлежит текущему пользователю
        if ($order->user_id !== $request->user()->id) {
            return response()->json([
                'message' => 'Доступ запрещен',
            ], 403);
        }

        $order->load(['items.product.images', 'city', 'user', 'store', 'bonusTransactions']);

        return response()->json([
            'order' => new OrderResource($order),
        ])->header('Cache-Control', 'private, no-store');
    }

    /**
     * Создать новый заказ
     */
    public function store(StoreOrderRequest $request, DeliveryPeriodAvailability $availability): JsonResponse
    {
        try {
            [$order, $store, $user, $authToken, $isNewUser] = DB::transaction(
                fn () => $this->createOrder($request, $availability),
                attempts: 3,
            );

            // Загружаем связи для ответа
            $order->load(['items.product.images', 'city', 'user', 'store', 'bonusTransactions']);

            $response = [
                'message' => 'Заказ создан успешно',
                'order' => new OrderResource($order),
            ];

            // Если это был гость — добавляем токен авторизации в ответ
            if ($authToken) {
                $response['auth_token'] = $authToken;
                $response['is_new_user'] = $isNewUser;
            }

            // Уведомление о создании заказа (до оплаты)
            if ($store->notify_order_created && $store->telegram_chat_id) {
                try {
                    app(TelegramService::class)->sendOrderCreatedNotification($order);
                } catch (\Exception $e) {
                    SiteLogger::warning('Не удалось отправить уведомление о создании заказа', [
                        'order_id' => $order->id,
                        'error' => $e->getMessage(),
                    ]);
                }
            }

            // Если оплата онлайн, создаем платеж в YooKassa
            if ($request->payment_type === 'online') {
                // Проверяем наличие данных YooKassa у магазина
                if (empty($store->yookassa_shop_id) || empty($store->yookassa_secret_key)) {
                    SiteLogger::warning('Онлайн-оплата невозможна: у магазина не настроены данные YooKassa', [
                        'order_id' => $order->id,
                        'store_id' => $store->address,
                    ]);

                    $order->update(['status' => 'cancelled', 'payment_status' => 'cancelled']);

                    return response()->json([
                        'message' => 'Онлайн-оплата временно недоступна. Мы с вами скоро свяжемся!',
                    ], 422);
                }

                try {
                    $paymentResult = $this->yooKassaService->createPayment(
                        order: $order,
                        store: $store,
                        authToken: $authToken // Передаём токен для включения в return URL
                    );

                    if (! $paymentResult['success']) {
                        throw new \RuntimeException('YooKassa не создала платёж.');
                    }

                    // Сохраняем данные платежа в заказ
                    $order->update([
                        'payment_id' => $paymentResult['payment_id'],
                        'payment_url' => $paymentResult['payment_url'],
                    ]);

                    $response['payment_url'] = $paymentResult['payment_url'];
                    $response['message'] = 'Заказ создан. Перейдите по ссылке для оплаты.';

                } catch (\Exception $e) {
                    SiteLogger::error('Ошибка создания платежа в YooKassa', [
                        'order_id' => $order->id,
                        'error' => $e->getMessage(),
                    ]);

                    // Если не удалось создать платёж, отменяем заказ
                    $order->update(['status' => 'cancelled', 'payment_status' => 'cancelled']);

                    return response()->json([
                        'message' => 'Ошибка при создании платежа. Попробуйте позже.',
                    ], 500);
                }
            } elseif ($request->payment_type === 'yandex_pay') {
                // Оплата через Yandex Pay (Сплит)
                if (!$store->yandex_pay_enabled || empty($store->yandex_pay_merchant_id) || empty($store->yandex_pay_api_key)) {
                    SiteLogger::warning('Yandex Pay недоступен: у магазина не настроены данные', [
                        'order_id' => $order->id,
                        'store_id' => $store->id,
                    ]);

                    $order->update(['status' => 'cancelled', 'payment_status' => 'cancelled']);

                    return response()->json([
                        'message' => 'Оплата через Яндекс Пэй временно недоступна.',
                    ], 422);
                }

                try {
                    $paymentResult = $this->yandexPayService->createPayment(
                        order: $order,
                        store: $store,
                        authToken: $authToken,
                        availablePaymentMethods: [$request->yandex_pay_method]
                    );

                    if (!$paymentResult['success']) {
                        SiteLogger::error('Yandex Pay: ошибка создания платежа', [
                            'order_id' => $order->id,
                            'error' => $paymentResult['error'] ?? 'unknown',
                        ]);

                        $order->update(['status' => 'cancelled', 'payment_status' => 'cancelled']);

                        return response()->json([
                            'message' => 'Ошибка при создании платежа через Яндекс Пэй. Попробуйте позже.',
                        ], 500);
                    }

                    $order->update([
                        'payment_url' => $paymentResult['payment_url'],
                    ]);

                    $response['payment_url'] = $paymentResult['payment_url'];
                    $response['message'] = 'Заказ создан. Перейдите по ссылке для оплаты.';

                } catch (\Exception $e) {
                    SiteLogger::error('Ошибка создания платежа в Yandex Pay', [
                        'order_id' => $order->id,
                        'error' => $e->getMessage(),
                    ]);

                    $order->update(['status' => 'cancelled', 'payment_status' => 'cancelled']);

                    return response()->json([
                        'message' => 'Ошибка при создании платежа. Попробуйте позже.',
                    ], 500);
                }
            } else {
                // Для наличной оплаты отправляем Telegram уведомление сразу
                try {
                    $this->telegramService->sendNewOrderNotification($order);
                } catch (\Exception $e) {
                    SiteLogger::warning('Не удалось отправить Telegram уведомление о заказе (оплата при получении)', [
                        'order_id' => $order->id,
                        'error' => $e->getMessage(),
                    ]);
                }
            }

            return response()->json($response, 201)->header('Cache-Control', 'private, no-store');

        } catch (\Illuminate\Validation\ValidationException $e) {
            throw $e;
        } catch (HttpResponseException $e) {
            return $e->getResponse();
        } catch (\Exception $e) {
            SiteLogger::error('Ошибка при создании заказа', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'message' => 'Ошибка при создании заказа',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /** @return array{Order, Store, User, ?string, bool} */
    private function createOrder(StoreOrderRequest $request, DeliveryPeriodAvailability $availability): array
    {
        // Определяем пользователя (авторизованный или гость)
        $user = $request->user();
        $authToken = null;
        $isNewUser = false;

        if (!$user) {
            // Гость — регистрируем или находим существующего пользователя
            $registrationResult = $this->guestRegistrationService->registerOrFind(
                name: $request->customer_name,
                phone: $request->customer_phone,
                email: $request->customer_email,
                cityId: $request->city_id
            );

            $user = $registrationResult['user'];
            $authToken = $registrationResult['token'];
            $isNewUser = $registrationResult['is_new'];

            //Логирование регистрации при оформлении заказа
//                Log::info('Гостевой заказ: пользователь создан', [
//                    'user_id' => $user->id,
//                    'is_new' => $isNewUser,
//                ]);
        }

        [$store, $deliveryZoneId, $deliveryCost, $subtotal, $discount, $promoCodeModel, $orderItems, $saleProductIds]
            = $this->priceOrder($request, $user->phone);

        $spent = $request->integer('bonus_points');
        $bonus = $this->bonuses->quote(
            $orderItems, $saleProductIds, (int) round($discount * 100), (int) round($deliveryCost * 100),
            $request->user(), $spent, $promoCodeModel !== null,
        );
        $total = $bonus['total_kopecks'] / 100;

        $periodRejection = $availability->rejectionReason($store, $request->delivery_date, $request->delivery_time);
        if ($periodRejection !== null) {
            throw new HttpResponseException(response()->json([
                'code' => $periodRejection,
                'message' => DeliveryPeriodAvailability::UNAVAILABLE_MESSAGE,
            ], 422));
        }

        // Создаем заказ
        $order = Order::create([
            'order_number' => Order::generateOrderNumber(),
            'status' => 'new',
            'payment_type' => $request->payment_type,
            'payment_status' => 'pending',
            'promo_code' => $request->promo_code,
            'user_id' => $user->id,
            'customer_phone' => $user->phone,
            'is_anonymous' => $request->is_anonymous ?? false,
            'recipient_name' => $request->recipient_name,
            'recipient_phone' => $request->recipient_phone,
            'recipient_social' => $request->recipient_social,
            'city_id' => $request->city_id,
            'store_id' => $store->id,
            'delivery_type' => $request->delivery_type,
            'delivery_address' => $request->delivery_address,
            'delivery_date' => $request->delivery_date,
            'delivery_time' => $request->delivery_time,
            'comment' => $request->comment,
            'subtotal' => $subtotal,
            'discount' => $discount,
            'delivery_cost' => $deliveryCost,
            'delivery_zone_id' => $deliveryZoneId,
            'total' => $total,
            'utm_source' => $request->utm_source,
            'utm_medium' => $request->utm_medium,
            'utm_campaign' => $request->utm_campaign,
            'utm_content' => $request->utm_content,
            'utm_term' => $request->utm_term,
            'from' => $request->from,
        ]);

        // Создаем позиции заказа
        foreach ($orderItems as $index => $item) {
            if ($bonus['enabled'] || $discount > 0) {
                $item['paid_kopecks'] = $bonus['paid_items_kopecks'][$index];
            }
            $order->items()->create($item);
        }

        if ($bonus['enabled']) {
            $this->bonuses->prepareOrder($order, $bonus['earned_points'], $spent, $bonus['payable_kopecks'], $bonus['capacity_kopecks'], $promoCodeModel !== null);
        }

        // Применяем промокод (увеличиваем счетчик использований)
        if ($promoCodeModel) {
            $this->promoCodeService->apply($promoCodeModel);
        }

        return [$order, $store, $user, $authToken, $isNewUser];
    }

    public function bonusQuote(\App\Http\Requests\Order\BonusQuoteRequest $request): JsonResponse
    {
        if (! $this->bonuses->settings()['enabled']) {
            return response()->json(['enabled' => false]);
        }

        [, , $delivery, , $discount, $promo, $items, $saleIds] =
            $this->priceOrder($request, $request->user()?->phone ?? $request->customer_phone);
        $quote = $this->bonuses->quote(
            $items, $saleIds, (int) round($discount * 100), (int) round($delivery * 100),
            $request->user(), $request->integer('bonus_points'), $promo !== null,
        );

        return response()->json(\Illuminate\Support\Arr::except($quote, ['paid_items_kopecks', 'capacity_kopecks']))
            ->header('Cache-Control', 'private, no-store');
    }

    private function priceOrder(Request $request, ?string $phone): array
    {
        // Находим магазин: по store_id из запроса или по city_id
        $store = null;
        if ($request->store_id) {
            $store = Store::where('id', $request->store_id)
                ->where('city_id', $request->city_id)
                ->where('is_active', true)
                ->first();
        }
        if (!$store) {
            $store = Store::where('city_id', $request->city_id)
                ->where('is_active', true)
                ->first();
        }

        if (!$store) {
            throw new HttpResponseException(response()->json([
                'message' => 'Магазин в выбранном городе не найден',
            ], 404));
        }

        if ($request->delivery_type === 'pickup' && $store->pickup_disabled) {
            throw new HttpResponseException(response()->json([
                'message' => 'Самовывоз из выбранного магазина отключён',
            ], 422));
        }

        // Подсчитываем суммы
        $subtotal = 0;

        // Проверяем, нужно ли применять массовое изменение цен
        $priceChangeInfo = $this->priceModifier->getPriceChangeInfo();
        $shouldModifyPrices = $priceChangeInfo !== null;

        // Валидация: проверяем активность товаров и принадлежность городу
        $productIds = array_column($request->items, 'product_id');
        $validProducts = Product::whereIn('id', $productIds)
            ->where('is_active', true)
            ->when($request->city_id, function ($q) use ($request) {
                $q->whereHas('cities', fn($c) => $c->where('cities.id', $request->city_id));
            })
            ->pluck('id')
            ->toArray();

        $invalidIds = array_diff($productIds, $validProducts);
        if (!empty($invalidIds)) {
            throw new HttpResponseException(response()->json([
                'success' => false,
                'message' => 'Некоторые товары недоступны или не принадлежат выбранному городу',
                'invalid_product_ids' => array_values($invalidIds),
            ], 422));
        }

        $orderItems = [];
        $saleProductIds = []; // ID товаров со скидкой (sale_price заполнен)

        foreach ($request->items as $item) {
            // Загружаем категории только если нужно применять изменение цен
            $product = $shouldModifyPrices
                ? Product::with('categories')->findOrFail($item['product_id'])
                : Product::findOrFail($item['product_id']);

            // Получаем цену с учетом массового изменения (если активировано)
            if ($shouldModifyPrices) {
                $prices = $this->priceModifier->getModifiedPrices($product);
                $price = $prices['sale_price'] ?? $prices['price'];
            } else {
                // Используем sale_price если есть, иначе обычную цену
                $price = $product->sale_price ?? $product->price;
            }

            // Товар считается со скидкой, если у него заполнено поле sale_price
            if ($product->sale_price !== null) {
                $saleProductIds[] = $product->id;
            }

            $quantity = $item['quantity'];
            $total = $price * $quantity;

            $subtotal += $total;

            $orderItems[] = [
                'product_id' => $product->id,
                'product_name' => $product->name,
                'quantity' => $quantity,
                'price' => $price,
                'total' => $total,
            ];
        }

        // Применяем промокод (если есть)
        $discount = 0;
        $promoCodeModel = null;

        if ($request->promo_code) {
            // Собираем цены товаров для расчёта применимой суммы
            $productPrices = [];
            foreach ($orderItems as $oi) {
                $productPrices[$oi['product_id']] = (float) $oi['price'];
            }

            $result = $this->promoCodeService->validateAndCalculate(
                code: $request->promo_code,
                subtotal: $subtotal,
                items: $request->items,
                customerPhone: $phone,
                productPrices: $productPrices,
                saleProductIds: $saleProductIds,
                cityId: $request->city_id ? (int) $request->city_id : null,
                deliveryDate: $request->delivery_date ?: null,
            );

            if (!$result['valid']) {
                throw new HttpResponseException(response()->json([
                    'message' => $result['message'],
                ], 422));
            }

            $discount = $result['discount'];
            $promoCodeModel = $result['promo_code'];
        }

        // Рассчитываем стоимость доставки (только для доставки, не для самовывоза)
        $deliveryCost = 0;
        $deliveryZoneId = null;

        if ($request->delivery_type === 'delivery') {
            // Проверяем, не выбран ли вариант "Уточнить у получателя"
            $isClarifyWithRecipient = $request->delivery_address === 'Уточнить у получателя';

            // Если адрес нужно уточнить, пропускаем расчет доставки
            if (!$isClarifyWithRecipient) {
                // Проверяем наличие координат
                if (!$request->filled(['delivery_latitude', 'delivery_longitude'])) {
                    throw new HttpResponseException(response()->json([
                        'message' => 'Координаты адреса обязательны для расчета стоимости доставки',
                    ], 422));
                }

                // Рассчитываем стоимость доставки (с учетом скидки по промокоду)
                $deliveryResult = $this->deliveryService->calculateDeliveryCost(
                    latitude: (float) $request->delivery_latitude,
                    longitude: (float) $request->delivery_longitude,
                    storeId: $store->id,
                    subtotal: $subtotal - $discount,
                    deliveryTime: $request->delivery_time,
                    deliveryDate: $request->delivery_date,
                );

                if (!$deliveryResult['success']) {
                    throw new HttpResponseException(response()->json([
                        'message' => $deliveryResult['message'],
                    ], 422));
                }

                $deliveryCost = $deliveryResult['delivery_cost'];
                $deliveryZoneId = $deliveryResult['zone_id'];

                if ($deliveryResult['store_id'] !== $store->id) {
                    $store = Store::findOrFail($deliveryResult['store_id']);
                }
            }
            // Если "Уточнить у получателя", стоимость доставки остается 0
        }

        if ($request->filled('expected_delivery_store_id') && $request->integer('expected_delivery_store_id') !== $store->id) {
            throw new HttpResponseException(response()->json([
                'code' => 'delivery_store_changed',
                'message' => 'Магазин доставки изменился. Выберите время из обновлённого списка.',
            ], 422));
        }

        return [$store, $deliveryZoneId, $deliveryCost, $subtotal, $discount, $promoCodeModel, $orderItems, $saleProductIds];
    }

    /**
     * Webhook для обработки уведомлений от YooKassa
     *
     * URL webhook: POST /api/v1/orders/yookassa-webhook
     * Документация: https://yookassa.ru/developers/using-api/webhooks
     */
    public function yookassaWebhook(Request $request): JsonResponse
    {
        // Валидация IP-адресов YooKassa
        // https://yookassa.ru/developers/using-api/webhooks#ip
        $allowedIps = [
            '185.71.76.0/27',
            '185.71.77.0/27',
            '77.75.153.0/25',
            '77.75.156.11',
            '77.75.156.35',
            '77.75.154.128/25',
            '2a02:5180::/32',
        ];

        $clientIp = $request->ip();
        $isAllowedIp = false;

        foreach ($allowedIps as $allowedIp) {
            if ($this->ipInRange($clientIp, $allowedIp)) {
                $isAllowedIp = true;
                break;
            }
        }

        if (!$isAllowedIp) {
            SiteLogger::warning('YooKassa webhook: запрос с неразрешённого IP', [
                'ip' => $clientIp,
            ]);
            return response()->json(['error' => 'Forbidden'], 403);
        }

        try {
            $requestBody = $request->getContent();

            // Парсим уведомление через сервис
            $notification = $this->yooKassaService->parseWebhookNotification($requestBody);

            if (!$notification) {
                SiteLogger::error('YooKassa webhook: не удалось распарсить уведомление');
                return response()->json(['error' => 'Invalid notification'], 400);
            }

            $event = $notification['event'];
            $paymentId = $notification['payment_id'];
            $orderId = $notification['order_id'];
            $status = $notification['status'];

//            Log::info('YooKassa webhook: обработка события', [
//                'event' => $event,
//                'payment_id' => $paymentId,
//                'order_id' => $orderId,
//                'status' => $status,
//            ]);

            // Находим заказ
            $order = Order::where('payment_id', $paymentId)->first();

            if (!$order && $orderId) {
                $order = Order::find($orderId);
            }

            if (!$order) {
//                Log::error('YooKassa webhook: заказ не найден', [
//                    'payment_id' => $paymentId,
//                    'order_id' => $orderId,
//                ]);
                return response()->json(['error' => 'Order not found'], 404);
            }

            if ($event === 'refund.succeeded') {
                if ($order->payment_type !== 'online' || ! $order->store || $order->payment_id !== $paymentId) {
                    return response()->json(['error' => 'Refund does not match order'], 422);
                }
                $refund = $this->yooKassaService->getRefund($notification['refund_id'], $order->store);
                if (! $refund || $refund->getPaymentId() !== $paymentId || $refund->getStatus() !== 'succeeded') {
                    return response()->json(['error' => 'Refund could not be verified'], 503);
                }
                if ($refund->getAmount()->getCurrency() === 'RUB' &&
                    (int) round((float) $refund->getAmount()->getValue() * 100) === (int) round((float) $order->total * 100)) {
                    if ($this->cancelOnlinePayment($order, pendingOnly: false)) {
                        $this->telegramService->sendOrderCancelledNotification($order);
                    }
                }

                return response()->json(['status' => 'success']);
            }

            if ($order->bonusTransactions()->exists()) {
                if ($order->payment_type !== 'online' || ! $order->store || ($order->payment_id && $order->payment_id !== $paymentId)) {
                    return response()->json(['error' => 'Payment does not match order'], 422);
                }
                $verified = $this->yooKassaService->getPayment($paymentId, $order->store);
                if (! $verified || $verified->getStatus() !== $status ||
                    (int) round((float) $verified->getAmount()->getValue() * 100) !== (int) round((float) $order->total * 100) ||
                    $verified->getAmount()->getCurrency() !== 'RUB' || (string) $verified->getMetadata()?->order_id !== (string) $order->id) {
                    return response()->json(['error' => 'Payment could not be verified'], 503);
                }
            }

            // Обрабатываем события от Юкассы
            switch ($event) {
                case 'payment.succeeded':
                    if (! $this->confirmOnlinePayment($order)) {
                        break;
                    }

                    // Загружаем связи для писем
                    $order->load(['items', 'user']);

                    // Отправляем Telegram уведомление магазину
                    $this->telegramService->sendNewOrderNotification($order);

                    // Email-уведомление клиенту о созданном заказе
                    if ($order->user && $order->user->email) {
                        $this->emailService->send($order->user->email, new NewOrderMail($order));
                    }

//                    Log::info('YooKassa webhook: платёж успешен', [
//                        'order_id' => $order->id,
//                        'order_number' => $order->order_number,
//                    ]);
                    break;

                case 'payment.canceled':
                    if (! $this->cancelOnlinePayment($order)) {
                        break;
                    }

                    // Загружаем связи для писем
                    $order->load(['items', 'user']);

                    // Отправляем Telegram уведомление магазину об отмене заказа
                    $this->telegramService->sendOrderCancelledNotification($order);

                    // Email-уведомление клиенту об отмене заказа
                    if ($order->user && $order->user->email) {
                        $this->emailService->send($order->user->email, new OrderPaymentCancelledMail($order));
                    }

                    SiteLogger::info('YooKassa webhook: платёж отменён', [
                        'order_id' => $order->id,
                        'order_number' => $order->order_number,
                    ]);
                    break;

                default:
                    SiteLogger::info('YooKassa webhook: неизвестное событие', [
                        'event' => $event,
                    ]);
            }

            return response()->json(['status' => 'success']);

        } catch (\Exception $e) {
            SiteLogger::error('YooKassa webhook: ошибка обработки', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    /**
     * Webhook для обработки уведомлений от Yandex Pay
     *
     * URL webhook: POST /api/v1/yandex-pay/webhook
     * Документация: https://pay.yandex.ru/docs/ru/custom/backend/merchant-api/webhook
     */
    public function yandexPayWebhook(Request $request): JsonResponse
    {
        try {
            $rawBody = $request->getContent();
            $payload = $request->json()->all();

            // Парсим уведомление через сервис
            $notification = $this->yandexPayService->parseWebhookNotification(
                !empty($payload) ? $payload : $rawBody
            );

            if (!$notification) {
                SiteLogger::error('Yandex Pay webhook: не удалось распарсить уведомление');
                return response()->json(['error' => 'Invalid notification'], 400);
            }

            $event = $notification['event'];
            $orderNumber = $notification['order_id']; // orderId в Yandex Pay = наш order_number
            $paymentStatus = $notification['payment_status'];

            // Находим заказ по order_number (orderId в Yandex Pay = наш order_number)
            $order = Order::where('order_number', $orderNumber)->first();

            if (!$order) {
                SiteLogger::error('Yandex Pay webhook: заказ не найден', [
                    'order_number' => $orderNumber,
                ]);
                return response()->json(['error' => 'Order not found'], 404);
            }

            if ($order->bonusTransactions()->exists()) {
                if ($order->payment_type !== 'yandex_pay' || ! $order->store) {
                    return response()->json(['error' => 'Payment does not match order'], 422);
                }

                $verified = $this->yandexPayService->getOrder($order->order_number, $order->store);
                $remote = $verified['order'] ?? $verified;
                if (! $remote || (string) ($remote['orderId'] ?? '') !== $order->order_number ||
                    (int) round((float) data_get($remote, 'cart.total.amount', 0) * 100) !== (int) round((float) $order->total * 100)) {
                    return response()->json(['error' => 'Payment could not be verified'], 503);
                }

                $this->handleYandexPayOrderStatusUpdate($order, $remote['paymentStatus'] ?? null, $notification);

                return response()->json(['status' => 'success']);
            }

            // Обрабатываем события
            if ($event === 'ORDER_STATUS_UPDATED') {
                $this->handleYandexPayOrderStatusUpdate($order, $paymentStatus, $notification);
            } elseif ($event === 'OPERATION_STATUS_UPDATED') {
                $this->handleYandexPayOperationStatusUpdate($order, $notification);
            } else {
                return response()->json(['status' => 'success']);
            }

            return response()->json(['status' => 'success']);

        } catch (\Exception $e) {
            SiteLogger::error('Yandex Pay webhook: ошибка обработки', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    private function cancelOnlinePayment(Order $order, bool $pendingOnly = true): bool
    {
        if (! $order->cancelPayment($pendingOnly)) {
            return false;
        }

        $order->refresh();

        return true;
    }

    private function confirmOnlinePayment(Order $order): bool
    {
        return DB::transaction(function () use ($order): bool {
            $current = Order::query()->lockForUpdate()->findOrFail($order->id);
            if ($current->payment_status === 'succeeded' || $current->status === 'cancelled') {
                return false;
            }

            $current->update([
                'payment_status' => 'succeeded',
                'status' => $current->status === 'new' ? 'processing' : $current->status,
            ]);
            $order->refresh();

            return true;
        }, attempts: 3);
    }

    /**
     * Обработка изменения статуса заказа в Yandex Pay
     */
    private function handleYandexPayOrderStatusUpdate(Order $order, ?string $paymentStatus, array $notification): void
    {
        switch ($paymentStatus) {
            case 'AUTHORIZED':
            case 'CAPTURED':
                // Платёж успешен
                if ($this->confirmOnlinePayment($order)) {

                    $order->load(['items', 'user', 'store']);

                    // Telegram уведомление магазину
                    $this->telegramService->sendNewOrderNotification($order);

                    // Email клиенту
                    if ($order->user && $order->user->email) {
                        $this->emailService->send($order->user->email, new NewOrderMail($order));
                    }

                    // ФИСКАЛИЗАЦИЯ: Пробить чек в Evotor
                    if ($order->store->evotor_enabled) {
                        $receipt = $this->evotorService->createReceipt($order, $order->store);

                        if ($receipt['success']) {
                            $order->update([
                                'evotor_receipt_uuid' => $receipt['receipt_uuid'] ?? null,
                                'evotor_receipt_id' => $receipt['receipt_id'] ?? null,
                                'evotor_error' => null,
                            ]);

                            SiteLogger::info('Evotor: чек отправлен на фискализацию', [
                                'order_id' => $order->id,
                                'order_number' => $order->order_number,
                                'receipt_uuid' => $receipt['receipt_uuid'] ?? null,
                            ]);

                            // Запустить фоновую задачу для проверки статуса
                            EvotorReceiptCheckJob::dispatch(
                                $order->id,
                                $receipt['receipt_uuid']
                            );
                        } else {
                            SiteLogger::error('Evotor: ошибка при отправке чека на фискализацию', [
                                'order_id' => $order->id,
                                'order_number' => $order->order_number,
                                'error' => $receipt['error'] ?? null,
                            ]);

                            // Сохраняем ошибку в заказ
                            $order->update([
                                'evotor_error' => $receipt['error'] ?? 'Неизвестная ошибка',
                            ]);
                        }
                    }
                }
                break;

            case 'AUTHORIZATION_FAILED':
            case 'DECLINED':
            case 'CANCELLED':
                // Платёж не прошел
                if ($this->cancelOnlinePayment($order)) {
                    $this->telegramService->sendOrderCancelledNotification($order);

                    // Email уведомление об отмене
                    if ($order->user && $order->user->email) {
                        $this->emailService->send($order->user->email, new OrderPaymentCancelledMail($order));
                    }

//                    Log::info('Yandex Pay: платёж отменён', [
//                        'order_id' => $order->id,
//                        'order_number' => $order->order_number,
//                        'payment_status' => $paymentStatus,
//                    ]);
                }
                break;

            case 'REFUNDED':
                $this->handleYandexPayRefund($order, $notification);
                break;

            default:
                SiteLogger::info('Yandex Pay: неизвестный статус платежа', [
                    'order_id' => $order->id,
                    'payment_status' => $paymentStatus,
                ]);
        }
    }

    /**
     * Обработка изменения статуса операции в Yandex Pay
     */
    private function handleYandexPayOperationStatusUpdate(Order $order, array $notification): void
    {
        $operation = $notification['operation'] ?? null;

        if (!$operation) {
            return;
        }

        $operationType = $operation['operationType'] ?? null;
        $operationStatus = $operation['status'] ?? null;

//        Log::info('Yandex Pay webhook: обновление статуса операции', [
//            'order_number' => $order->order_number,
//            'operation_type' => $operationType,
//            'operation_status' => $operationStatus,
//        ]);

        // Обработка подтверждения авторизации
        if ($operationType === 'AUTHORIZE' && $operationStatus === 'SUCCESS') {
            if ($this->confirmOnlinePayment($order)) {

                $order->load(['items', 'user', 'store']);

                $this->telegramService->sendNewOrderNotification($order);

                if ($order->user && $order->user->email) {
                    $this->emailService->send($order->user->email, new NewOrderMail($order));
                }

                if ($order->store && !empty($order->store->evotor_token)) {
                    try {
                        app(EvotorService::class)->createReceipt($order, $order->store);
                    } catch (\Exception $e) {
                        SiteLogger::warning('Evotor: ошибка пробития чека', [
                            'order_id' => $order->id,
                            'error' => $e->getMessage(),
                        ]);
                    }
                }
            }
        }

        // Обработка отмены
        if (in_array($operationType, ['VOID', 'REFUND']) && $operationStatus === 'SUCCESS') {
            $this->handleYandexPayRefund($order, $notification);
        }
    }

    /**
     * Обработка возврата платежа и создание refund-чека в Evotor.
     */
    private function handleYandexPayRefund(Order $order, array $notification): void
    {
        if ($this->cancelOnlinePayment($order, pendingOnly: false)) {
            $order->load(['items', 'user', 'store']);

            $this->telegramService->sendOrderCancelledNotification($order);

            if ($order->user && $order->user->email) {
                $this->emailService->send($order->user->email, new OrderPaymentCancelledMail($order));
            }
        }

        if (!$order->store || !$order->store->evotor_enabled) {
            return;
        }

        if (!empty($order->evotor_refund_receipt_uuid)) {
//            Log::info('Evotor: refund-чек уже был создан', [
//                'order_id' => $order->id,
//                'order_number' => $order->order_number,
//                'refund_receipt_uuid' => $order->evotor_refund_receipt_uuid,
//            ]);
            return;
        }

        $refund = $this->evotorService->createRefundReceipt($order, $order->store);

        if ($refund['success']) {
            $order->update([
                'evotor_refund_receipt_uuid' => $refund['receipt_uuid'] ?? null,
                'evotor_refund_receipt_id' => $refund['receipt_id'] ?? null,
                'evotor_refund_error' => null,
            ]);

            SiteLogger::info('Evotor: refund-чек отправлен на фискализацию', [
                'order_id' => $order->id,
                'order_number' => $order->order_number,
                'refund_receipt_uuid' => $refund['receipt_uuid'] ?? null,
                'yandex_event' => $notification['event'] ?? null,
            ]);

            EvotorReceiptCheckJob::dispatch(
                $order->id,
                $refund['receipt_uuid'],
                true
            );

            return;
        }

        SiteLogger::error('Evotor: ошибка при отправке refund-чека', [
            'order_id' => $order->id,
            'order_number' => $order->order_number,
            'error' => $refund['error'] ?? null,
        ]);

        $order->update([
            'evotor_refund_error' => $refund['error'] ?? 'Неизвестная ошибка',
        ]);
    }

    /**
     * Обработчик вебхука от Evotor для получения результата фискализации
     * (опционально, если указан callback_url в запросе на создание чека)
     */
    public function evotorWebhook(Request $request): JsonResponse
    {
        try {
            $payload = $request->all();
            $orderNumber = $request->query('order_number')
                ?? $payload['external_id'] ?? null;

            $uuid = $payload['uuid'] ?? null;

            $order = null;
            if ($orderNumber) {
                $order = Order::where('order_number', $orderNumber)->first();
            }

            if (!$order && $uuid) {
                $order = Order::where('evotor_receipt_uuid', $uuid)->first();
            }

            if (!$order && !empty($payload['id'])) {
                $order = Order::where('evotor_receipt_id', $payload['id'])->first();
            }

            if (!$order) {
                return response()->json(['status' => 'success']);
            }

            $documentStatus = strtoupper((string) ($payload['documentStatus'] ?? $payload['status'] ?? ''));
            $documentStatus = match ($documentStatus) {
                'DONE' => 'READY',
                'FAIL' => 'FAILED',
                'WAIT' => 'PROCESSING',
                default => $documentStatus,
            };
            $operationStatus = $payload['operation']['status'] ?? null;
            $operationType = $payload['operation']['operationType'] ?? null;

            if (!$documentStatus && !$operationType) {
                return response()->json(['status' => 'success']);
            }

            if (!$documentStatus && $operationType && $operationStatus === 'SUCCESS') {
                return response()->json(['status' => 'success']);
            }

            switch ($documentStatus) {
                case 'READY':
                    $order->update([
                        'evotor_receipt_id' => $payload['id'] ?? data_get($payload, 'payload.fiscal_document_number'),
                        'evotor_fiscalized_at' => now(),
                        'evotor_error' => null,
                    ]);
                    break;

                case 'FAILED':
                    $errorText = $payload['error']['text'] ?? 'Ошибка при фискализации';
                    $order->update([
                        'evotor_receipt_id' => $payload['id'] ?? data_get($payload, 'payload.fiscal_document_number'),
                        'evotor_error' => $errorText,
                    ]);
                    break;

                default:
                    return response()->json(['status' => 'success']);
            }

            return response()->json(['status' => 'success']);

        } catch (\Exception $e) {
            SiteLogger::error('Evotor webhook: ошибка обработки', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    /**
     * Проверка, входит ли IP-адрес в диапазон CIDR
     *
     * @param string $ip
     * @param string $range
     * @return bool
     */
    private function ipInRange(string $ip, string $range): bool
    {
        // Если это не диапазон, а конкретный IP
        if (strpos($range, '/') === false) {
            return $ip === $range;
        }

        // IPv6
        if (strpos($range, ':') !== false) {
            // Упрощённая проверка для IPv6 — проверяем префикс
            [$subnet, $bits] = explode('/', $range);
            // Для IPv6 нужна более сложная логика, пока пропускаем IPv6 адреса
            if (strpos($ip, ':') !== false) {
                return strpos($ip, rtrim($subnet, ':')) === 0;
            }
            return false;
        }

        // IPv4
        [$subnet, $bits] = explode('/', $range);
        $ip = ip2long($ip);
        $subnet = ip2long($subnet);
        $mask = -1 << (32 - (int)$bits);
        $subnet &= $mask;

        return ($ip & $mask) === $subnet;
    }
}
