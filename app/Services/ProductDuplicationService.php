<?php

namespace App\Services;

use App\Models\Product;
use App\Models\ProductImage;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ProductDuplicationService
{
    /**
     * Ключ кэша для прогресса дублирования.
     */
    public static function cacheKey(int $userId): string
    {
        return "product_duplication:{$userId}";
    }

    /**
     * Дублировать товары из одного города в другой.
     *
     * @param int $sourceCityId Город-источник
     * @param int $targetCityId Город-назначение
     * @param array $categoryIds Категории для фильтрации
     * @param int $userId ID пользователя для прогресса в cache
     * @return array{total: int, copied: int, skipped: int}
     */
    public function duplicate(int $sourceCityId, int $targetCityId, array $categoryIds, int $userId): array
    {
        $cacheKey = self::cacheKey($userId);

        // Получаем товары из города-источника с нужными категориями
        $products = Product::query()
            ->whereHas('cities', fn ($q) => $q->where('cities.id', $sourceCityId))
            ->whereHas('categories', fn ($q) => $q->whereIn('categories.id', $categoryIds))
            ->with(['categories', 'tags', 'ingredients', 'images'])
            ->get();

        $total = $products->count();
        $copied = 0;
        $skipped = 0;

        Cache::put($cacheKey, [
            'status' => 'in_progress',
            'total' => $total,
            'copied' => 0,
            'skipped' => 0,
        ], now()->addHours(2));

        foreach ($products as $product) {
            // Контроль дублей: проверяем, есть ли уже копия этого товара в городе-назначении
            $alreadyExists = Product::query()
                ->where('source_product_id', $product->id)
                ->whereHas('cities', fn ($q) => $q->where('cities.id', $targetCityId))
                ->exists();

            if ($alreadyExists) {
                $skipped++;
                $this->updateProgress($cacheKey, $total, $copied, $skipped);
                continue;
            }

            DB::transaction(function () use ($product, $targetCityId) {
                // Создаём копию товара
                $newProduct = Product::create([
                    'name' => $product->name,
                    'description' => $product->description,
                    'price' => $product->price,
                    'sale_price' => $product->sale_price,
                    'width' => $product->width,
                    'height' => $product->height,
                    'sort_order' => $product->sort_order,
                    'is_active' => $product->is_active,
                    'source_product_id' => $product->id,
                ]);

                // Привязка к городу-назначению
                $newProduct->cities()->attach($targetCityId);

                // Копируем категории
                $newProduct->categories()->sync($product->categories->pluck('id')->toArray());

                // Копируем теги
                $newProduct->tags()->sync($product->tags->pluck('id')->toArray());

                // Копируем ингредиенты с pivot quantity
                $ingredientData = [];
                foreach ($product->ingredients as $ingredient) {
                    $ingredientData[$ingredient->id] = ['quantity' => $ingredient->pivot->quantity];
                }
                $newProduct->ingredients()->sync($ingredientData);

                // Копируем изображения (физическое копирование файлов)
                $this->duplicateImages($product, $newProduct);
            });

            $copied++;
            $this->updateProgress($cacheKey, $total, $copied, $skipped);
        }

        Cache::put($cacheKey, [
            'status' => 'completed',
            'total' => $total,
            'copied' => $copied,
            'skipped' => $skipped,
        ], now()->addMinutes(10));

        return compact('total', 'copied', 'skipped');
    }

    /**
     * Удалить скопированные товары в выбранном городе.
     *
     * Если товар привязан к нескольким городам, из выбранного города он только отвязывается.
     * Полное удаление товара и файлов изображений выполняется только когда товар остаётся без других городов.
     *
     * @return array{total: int, removed_from_city: int, deleted_products: int, deleted_images: int}
     */
    public function deleteCopiedProductsInCity(int $cityId): array
    {
        $products = Product::query()
            ->whereNotNull('source_product_id')
            ->whereHas('cities', fn ($q) => $q->where('cities.id', $cityId))
            ->with(['images:id,product_id,image'])
            ->withCount('cities')
            ->get();

        $total = $products->count();
        $removedFromCity = 0;
        $deletedProducts = 0;
        $deletedImages = 0;
        $disk = Storage::disk('public');

        foreach ($products as $product) {
            DB::transaction(function () use (
                $product,
                $cityId,
                $disk,
                &$removedFromCity,
                &$deletedProducts,
                &$deletedImages
            ) {
                if ($product->cities_count > 1) {
                    $product->cities()->detach($cityId);
                    $removedFromCity++;
                    return;
                }

                $imagePaths = $product->images
                    ->pluck('image')
                    ->filter()
                    ->unique()
                    ->values();

                foreach ($imagePaths as $path) {
                    if ($disk->exists($path) && $disk->delete($path)) {
                        $deletedImages++;
                    }
                }

                $product->forceDelete();

                $removedFromCity++;
                $deletedProducts++;
            });
        }

        return [
            'total' => $total,
            'removed_from_city' => $removedFromCity,
            'deleted_products' => $deletedProducts,
            'deleted_images' => $deletedImages,
        ];
    }

    private function duplicateImages(Product $source, Product $target): void
    {
        $disk = Storage::disk('public');

        foreach ($source->images as $image) {
            if (!$image->image || !$disk->exists($image->image)) {
                continue;
            }

            // Генерируем уникальное имя для копии
            $extension = pathinfo($image->image, PATHINFO_EXTENSION);
            $newPath = 'products/' . Str::uuid() . '.' . $extension;

            $disk->copy($image->image, $newPath);

            ProductImage::create([
                'product_id' => $target->id,
                'image' => $newPath,
                'sort_order' => $image->sort_order,
            ]);
        }
    }

    private function updateProgress(string $cacheKey, int $total, int $copied, int $skipped): void
    {
        Cache::put($cacheKey, [
            'status' => 'in_progress',
            'total' => $total,
            'copied' => $copied,
            'skipped' => $skipped,
        ], now()->addHours(2));
    }
}
