<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Product;
use App\Models\PromoCode;
use Carbon\Carbon;

class PromoCodeService
{
    /**
     * Валидация промокода (базовые проверки)
     *
     * @param string $code
     * @return array{valid: bool, message: string|null, promo_code: PromoCode|null}
     */
    public function validate(string $code): array
    {
        $promoCode = PromoCode::where('code', $code)->first();

        if (!$promoCode) {
            return ['valid' => false, 'message' => 'Промокод не найден', 'promo_code' => null];
        }

        if (!$promoCode->is_active) {
            return ['valid' => false, 'message' => 'Промокод неактивен', 'promo_code' => null];
        }

        if ($promoCode->valid_from && Carbon::parse($promoCode->valid_from)->isFuture()) {
            return ['valid' => false, 'message' => 'Промокод еще не действует', 'promo_code' => null];
        }

        if ($promoCode->valid_until && Carbon::parse($promoCode->valid_until)->isPast()) {
            return ['valid' => false, 'message' => 'Срок действия промокода истек', 'promo_code' => null];
        }

        if ($promoCode->usage_limit && $promoCode->usage_count >= $promoCode->usage_limit) {
            return ['valid' => false, 'message' => 'Промокод исчерпан', 'promo_code' => null];
        }

        if (!$promoCode->discount_amount && !$promoCode->discount_percent) {
            return ['valid' => false, 'message' => 'Промокод настроен некорректно', 'promo_code' => null];
        }

        return ['valid' => true, 'message' => null, 'promo_code' => $promoCode];
    }

    /**
     * Проверка одноразового использования по номеру телефона
     */
    public function checkSingleUse(PromoCode $promoCode, ?string $customerPhone): array
    {
        if (!$promoCode->is_single_use) {
            return ['valid' => true, 'message' => null];
        }

        if (!$customerPhone) {
            return ['valid' => false, 'message' => 'Сначала заполните поле «Телефон заказчика»'];
        }

        $alreadyUsed = Order::where('promo_code', $promoCode->code)
            ->where('customer_phone', $customerPhone)
            ->whereNotIn('status', ['cancelled'])
            ->exists();

        if ($alreadyUsed) {
            return ['valid' => false, 'message' => 'Вы уже использовали этот промокод'];
        }

        return ['valid' => true, 'message' => null];
    }

    /**
     * Проверка ограничения по городу
     */
    public function checkCity(PromoCode $promoCode, ?int $cityId): array
    {
        $promoCode->loadMissing('cities');

        // Нет ограничений по городам — промокод действует везде
        if ($promoCode->cities->isEmpty()) {
            return ['valid' => true, 'message' => null];
        }

        if (!$cityId) {
            return ['valid' => false, 'message' => 'Промокод действует только в определённых городах'];
        }

        if (!$promoCode->cities->contains('id', $cityId)) {
            return ['valid' => false, 'message' => 'Промокод не действует в выбранном городе'];
        }

        return ['valid' => true, 'message' => null];
    }

    /**
     * Проверка ограничения по дате доставки/самовывоза заказа
     */
    public function checkDeliveryDate(PromoCode $promoCode, ?string $deliveryDate): array
    {
        // Нет ограничений по дате доставки — промокод действует для любой даты
        if (!$promoCode->delivery_date_from && !$promoCode->delivery_date_to) {
            return ['valid' => true, 'message' => null];
        }

        // Промокод ограничен по дате доставки, но дата не выбрана
        if (!$deliveryDate) {
            return [
                'valid' => false,
                'message' => 'Сначала выберите дату получения заказа',
            ];
        }

        try {
            $date = Carbon::parse($deliveryDate)->startOfDay();
        } catch (\Throwable $e) {
            return ['valid' => false, 'message' => 'Некорректная дата доставки'];
        }

        if ($promoCode->delivery_date_from
            && $date->lt(Carbon::parse($promoCode->delivery_date_from)->startOfDay())
        ) {
            return [
                'valid' => false,
                'message' => 'Промокод не действует на выбранную дату получения заказа',
            ];
        }

        if ($promoCode->delivery_date_to
            && $date->gt(Carbon::parse($promoCode->delivery_date_to)->startOfDay())
        ) {
            return [
                'valid' => false,
                'message' => 'Промокод не действует на выбранную дату получения заказа',
            ];
        }

        return ['valid' => true, 'message' => null];
    }

    /**
     * Проверка минимальной суммы корзины
     */
    public function checkMinimumCartAmount(PromoCode $promoCode, float $subtotal): array
    {
        if (!$promoCode->minimum_cart_amount) {
            return ['valid' => true, 'message' => null];
        }

        if ($subtotal < (float) $promoCode->minimum_cart_amount) {
            $amount = number_format((float) $promoCode->minimum_cart_amount, 0, '.', ' ');
            return [
                'valid' => false,
                'message' => "Промокод действует при сумме заказа от {$amount} ₽",
            ];
        }

        return ['valid' => true, 'message' => null];
    }

    /**
     * Получить ID товаров, к которым применяется промокод.
     * Учитывает привязку к товарам ИЛИ категориям.
     * Возвращает null, если промокод действует на все товары.
     *
     * @return array<int>|null
     */
    public function getApplicableProductIds(PromoCode $promoCode): ?array
    {
        $promoCode->loadMissing(['products', 'categories']);

        $productIds = $promoCode->products->pluck('id')->toArray();
        $categoryIds = $promoCode->categories->pluck('id')->toArray();

        // Нет ограничений — промокод на все товары
        if (empty($productIds) && empty($categoryIds)) {
            return null;
        }

        // Привязка к конкретным товарам
        if (!empty($productIds)) {
            return $productIds;
        }

        // Привязка к категориям — находим все товары из этих категорий
        return Product::whereHas('categories', function ($q) use ($categoryIds) {
            $q->whereIn('categories.id', $categoryIds);
        })->pluck('id')->toArray();
    }

    /**
     * Проверить применимость промокода к товарам в корзине
     *
     * @param array $items [['product_id' => int, 'quantity' => int], ...]
     */
    public function checkApplicability(PromoCode $promoCode, array $items): array
    {
        $applicableProductIds = $this->getApplicableProductIds($promoCode);

        // Нет ограничений — всё ок
        if ($applicableProductIds === null) {
            return ['valid' => true, 'message' => null, 'applicable_product_ids' => null];
        }

        $cartProductIds = collect($items)->pluck('product_id')->toArray();
        $matchingIds = array_intersect($cartProductIds, $applicableProductIds);

        if (empty($matchingIds)) {
            return [
                'valid' => false,
                'message' => 'Промокод не применим к товарам в вашей корзине',
                'applicable_product_ids' => $applicableProductIds,
            ];
        }

        return [
            'valid' => true,
            'message' => null,
            'applicable_product_ids' => $applicableProductIds,
        ];
    }

    /**
     * Отфильтровать товары со скидкой, если включена опция exclude_sale_products.
     *
     * @param PromoCode $promoCode
     * @param array $items [['product_id' => int, 'quantity' => int], ...]
     * @param array<int, float> $productPrices [product_id => unit_price]
     * @param array<int> $saleProductIds ID товаров у которых есть sale_price
     * @return array{items: array, productPrices: array, excluded_count: int}
     */
    public function filterOutSaleProducts(
        PromoCode $promoCode,
        array $items,
        array $productPrices,
        array $saleProductIds
    ): array {
        if (!$promoCode->exclude_sale_products) {
            return [
                'items'          => $items,
                'productPrices'  => $productPrices,
                'excluded_count' => 0,
            ];
        }

        $filteredItems = [];
        $filteredPrices = $productPrices;
        $excludedCount = 0;

        foreach ($items as $item) {
            $pid = $item['product_id'];

            if (in_array($pid, $saleProductIds)) {
                $excludedCount++;
                unset($filteredPrices[$pid]);
            } else {
                $filteredItems[] = $item;
            }
        }

        return [
            'items'          => $filteredItems,
            'productPrices'  => $filteredPrices,
            'excluded_count' => $excludedCount,
        ];
    }

    /**
     * Рассчитать скидку по промокоду
     *
     * @param PromoCode $promoCode
     * @param float $subtotal Сумма товаров, к которым применяется промокод
     * @return array{discount: float, total: float}
     */
    public function calculateDiscount(PromoCode $promoCode, float $subtotal): array
    {
        $discount = 0;

        if ($promoCode->discount_amount) {
            $discount = (float) $promoCode->discount_amount;
        } elseif ($promoCode->discount_percent) {
            $discount = $subtotal * ($promoCode->discount_percent / 100);
        }

        $discount = round($discount, 2);

        // Скидка не может превышать (subtotal - 1)
        $maxDiscount = $subtotal - 1;
        if ($discount > $maxDiscount) {
            $discount = max(0, $maxDiscount);
        }

        $total = $subtotal - $discount;

        if ($total < 1) {
            $total = 1;
            $discount = $subtotal - 1;
        }

        return [
            'discount' => round($discount, 2),
            'total' => round($total, 2),
        ];
    }

    /**
     * Применить промокод (увеличить счетчик использований)
     */
    public function apply(PromoCode $promoCode): void
    {
        $promoCode->increment('usage_count');
    }

    /**
     * Валидация и расчет скидки в одном методе
     *
     * @param string $code
     * @param float $subtotal Общая сумма корзины
     * @param array $items [['product_id' => int, 'quantity' => int], ...]
     * @param string|null $customerPhone Телефон клиента (для проверки одноразового использования)
     * @param array<int, float> $productPrices [product_id => unit_price] — текущие цены товаров
     * @param array<int> $saleProductIds ID товаров у которых есть sale_price
     * @param int|null $cityId ID города заказа (для проверки ограничения по городу)
     * @param string|null $deliveryDate Дата доставки/самовывоза заказа (для проверки ограничения по дате)
     * @return array{valid: bool, message: string|null, promo_code: PromoCode|null, discount: float, total: float}
     */
    public function validateAndCalculate(
        string $code,
        float $subtotal,
        array $items = [],
        ?string $customerPhone = null,
        array $productPrices = [],
        array $saleProductIds = [],
        ?int $cityId = null,
        ?string $deliveryDate = null
    ): array {
        $fail = fn(string $message) => [
            'valid'      => false,
            'message'    => $message,
            'promo_code' => null,
            'discount'   => 0,
            'total'      => $subtotal,
        ];

        // 1. Базовая валидация
        $validation = $this->validate($code);
        if (!$validation['valid']) {
            return $fail($validation['message']);
        }

        $promoCode = $validation['promo_code'];

        // 2. Проверка ограничения по городу
        $cityCheck = $this->checkCity($promoCode, $cityId);
        if (!$cityCheck['valid']) {
            return $fail($cityCheck['message']);
        }

        // 3. Проверка ограничения по дате доставки/самовывоза
        $deliveryDateCheck = $this->checkDeliveryDate($promoCode, $deliveryDate);
        if (!$deliveryDateCheck['valid']) {
            return $fail($deliveryDateCheck['message']);
        }

        // 4. Проверка минимальной суммы корзины
        $minCheck = $this->checkMinimumCartAmount($promoCode, $subtotal);
        if (!$minCheck['valid']) {
            return $fail($minCheck['message']);
        }

        // 5. Проверка одноразового использования
        $singleUseCheck = $this->checkSingleUse($promoCode, $customerPhone);
        if (!$singleUseCheck['valid']) {
            return $fail($singleUseCheck['message']);
        }

        // 6. Исключить товары со скидкой (если опция включена)
        $filtered = $this->filterOutSaleProducts($promoCode, $items, $productPrices, $saleProductIds);
        $items         = $filtered['items'];
        $productPrices = $filtered['productPrices'];

        // Если после фильтрации не осталось товаров — промокод неприменим
        if ($filtered['excluded_count'] > 0 && empty($items)) {
            return $fail('Промокод не применяется к товарам со скидкой');
        }

        // 7. Проверка применимости к товарам в корзине
        $applicability = $this->checkApplicability($promoCode, $items);
        if (!$applicability['valid']) {
            return $fail($applicability['message']);
        }

        // 8. Рассчитать сумму, к которой применяется скидка
        $applicableSubtotal   = $subtotal;
        $applicableProductIds = $applicability['applicable_product_ids'];

        if ($applicableProductIds !== null && !empty($productPrices)) {
            // Скидка только на товары из привязки (продукты/категории)
            $applicableSubtotal = 0;
            foreach ($items as $item) {
                $pid = $item['product_id'];
                if (in_array($pid, $applicableProductIds) && isset($productPrices[$pid])) {
                    $applicableSubtotal += $productPrices[$pid] * $item['quantity'];
                }
            }
        } elseif ($filtered['excluded_count'] > 0 && !empty($productPrices)) {
            // Скидка только на товары без sale_price
            $applicableSubtotal = 0;
            foreach ($items as $item) {
                $pid = $item['product_id'];
                if (isset($productPrices[$pid])) {
                    $applicableSubtotal += $productPrices[$pid] * $item['quantity'];
                }
            }
        }

        // 9. Расчёт скидки
        $calculation = $this->calculateDiscount($promoCode, $applicableSubtotal);

        return [
            'valid'      => true,
            'message'    => null,
            'promo_code' => $promoCode,
            'discount'   => $calculation['discount'],
            'total'      => round($subtotal - $calculation['discount'], 2),
        ];
    }
}
