<?php

namespace App\Services;

use App\Models\City;
use App\Models\IngredientPrice;
use Illuminate\Support\Collection;

class IngredientCostCalculator
{
    /**
     * Рассчитывает себестоимость состава товара (сумма цена_составника * количество)
     * отдельно для каждого переданного города.
     *
     * @param  array<int, array{ingredient_id?: int|string|null, quantity?: int|float|string|null}>  $composition
     * @param  array<int, int|string>  $cityIds
     * @return array{perCity: Collection<int, array{city_id: int, name: string, cost: float}>, max: float}
     */
    public function calculate(array $composition, array $cityIds): array
    {
        $composition = collect($composition)
            ->filter(fn (array $item) => filled($item['ingredient_id'] ?? null))
            ->values();

        $cityIds = collect($cityIds)->filter()->unique()->values();

        if ($composition->isEmpty() || $cityIds->isEmpty()) {
            return [
                'perCity' => collect(),
                'max' => 0.0,
            ];
        }

        $ingredientIds = $composition->pluck('ingredient_id')->unique()->values();

        $prices = IngredientPrice::query()
            ->whereIn('ingredient_id', $ingredientIds)
            ->whereIn('city_id', $cityIds)
            ->get()
            ->groupBy('city_id');

        $cityNames = City::query()->whereIn('id', $cityIds)->pluck('name', 'id');

        $perCity = $cityIds->map(function ($cityId) use ($composition, $prices, $cityNames) {
            $cityPrices = ($prices->get($cityId) ?? collect())->keyBy('ingredient_id');

            $cost = $composition->sum(function (array $item) use ($cityPrices) {
                $quantity = (float) ($item['quantity'] ?? 1);
                $price = (float) ($cityPrices->get($item['ingredient_id'])?->price ?? 0);

                return $price * $quantity;
            });

            return [
                'city_id' => (int) $cityId,
                'name' => $cityNames->get($cityId, "Город #{$cityId}"),
                'cost' => round($cost, 2),
            ];
        });

        return [
            'perCity' => $perCity,
            'max' => (float) ($perCity->max('cost') ?? 0.0),
        ];
    }
}
