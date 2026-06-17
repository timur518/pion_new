<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Product;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CartController extends Controller
{
    /**
     * Валидация товаров корзины.
     * Проверяет is_active и принадлежность к городу.
     * Возвращает список невалидных товаров (неактивных или не из указанного города).
     */
    public function validate(Request $request): JsonResponse
    {
        $request->validate([
            'product_ids' => ['required', 'array', 'min:1'],
            'product_ids.*' => ['integer'],
            'city_id' => ['nullable', 'integer'],
        ]);

        $productIds = $request->input('product_ids');
        $cityId = $request->input('city_id');

        // Загружаем все запрошенные товары с их городами
        $products = Product::whereIn('id', $productIds)
            ->with(['cities:id', 'images'])
            ->get(['id', 'name', 'is_active']);

        $unavailable = [];

        foreach ($productIds as $productId) {
            $product = $products->firstWhere('id', $productId);

            // Товар не найден или неактивен
            if (!$product || !$product->is_active) {
                $unavailable[] = [
                    'id' => $productId,
                    'name' => $product?->name ?? 'Неизвестный товар',
                    'image' => $product && $product->images->isNotEmpty()
                        ? url(\Illuminate\Support\Facades\Storage::disk('public')->url($product->images->first()->path))
                        : null,
                    'reason' => 'inactive',
                ];
                continue;
            }

            // Товар не принадлежит выбранному городу
            if ($cityId && !$product->cities->contains('id', $cityId)) {
                $unavailable[] = [
                    'id' => $product->id,
                    'name' => $product->name,
                    'image' => $product->images->isNotEmpty()
                        ? url(\Illuminate\Support\Facades\Storage::disk('public')->url($product->images->first()->path))
                        : null,
                    'reason' => 'wrong_city',
                ];
            }
        }

        return response()->json([
            'success' => true,
            'unavailable' => $unavailable,
        ]);
    }
}
