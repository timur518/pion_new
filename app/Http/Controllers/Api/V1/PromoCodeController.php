<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\PromoCode\ValidatePromoCodeRequest;
use App\Models\Product;
use App\Services\PromoCodeService;
use App\Services\PriceModifierService;
use Illuminate\Http\JsonResponse;

class PromoCodeController extends Controller
{
    public function __construct(
        private PromoCodeService $promoCodeService,
        private PriceModifierService $priceModifier
    ) {}

    /**
     * Валидация промокода и расчет скидки
     *
     * POST /api/v1/promo-codes/validate
     *
     * @param ValidatePromoCodeRequest $request
     * @return JsonResponse
     */
    public function validate(ValidatePromoCodeRequest $request): JsonResponse
    {
        $code = $request->input('code');
        $items = $request->input('items');

        // Проверяем, нужно ли применять массовое изменение цен
        $priceChangeInfo = $this->priceModifier->getPriceChangeInfo();
        $shouldModifyPrices = $priceChangeInfo !== null;

        $productIds = collect($items)->pluck('product_id')->toArray();

        // Загружаем категории только если нужно применять изменение цен
        $products = $shouldModifyPrices
            ? Product::with('categories')->whereIn('id', $productIds)->get()->keyBy('id')
            : Product::whereIn('id', $productIds)->get()->keyBy('id');

        // Рассчитать subtotal, собрать цены и список товаров со скидкой
        $subtotal = 0;
        $productPrices = [];  // текущие цены (с учётом скидок и массового изменения)
        $saleProductIds = []; // ID товаров, у которых есть sale_price

        foreach ($items as $item) {
            $product = $products->get($item['product_id']);
            if (!$product) {
                continue;
            }

            if ($shouldModifyPrices) {
                $prices = $this->priceModifier->getModifiedPrices($product);
                $currentPrice = $prices['sale_price'] ?? $prices['price'];
            } else {
                $currentPrice = (float) ($product->sale_price ?? $product->price);
            }

            // Товар считается со скидкой если у него заполнено поле sale_price
            if ($product->sale_price !== null) {
                $saleProductIds[] = $product->id;
            }

            $subtotal += $currentPrice * $item['quantity'];
            $productPrices[$product->id] = $currentPrice;
        }

        // Телефон клиента (для проверки одноразового использования)
        $customerPhone = $request->input('customer_phone');

        // ID города (для проверки ограничения по городу)
        $cityId = $request->input('city_id') ? (int) $request->input('city_id') : null;

        // Дата доставки/самовывоза (для проверки ограничения по дате)
        $deliveryDate = $request->input('delivery_date') ?: null;

        // Валидация и расчет скидки
        $result = $this->promoCodeService->validateAndCalculate(
            code: $code,
            subtotal: $subtotal,
            items: $items,
            customerPhone: $customerPhone,
            productPrices: $productPrices,
            saleProductIds: $saleProductIds,
            cityId: $cityId,
            deliveryDate: $deliveryDate,
        );

        if (!$result['valid']) {
            return response()->json([
                'valid'   => false,
                'message' => $result['message'],
            ], 422);
        }

        return response()->json([
            'valid' => true,
            'promo_code' => [
                'code'           => $result['promo_code']->code,
                'discount_type'  => $result['promo_code']->discount_amount ? 'fixed' : 'percentage',
                'discount_value' => $result['promo_code']->discount_amount
                    ? (float) $result['promo_code']->discount_amount
                    : $result['promo_code']->discount_percent,
            ],
            'calculation' => [
                'subtotal' => round($subtotal, 2),
                'discount' => $result['discount'],
                'total'    => $result['total'],
            ],
        ]);
    }
}

