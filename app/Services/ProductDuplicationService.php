<?php

namespace App\Services;

use App\Models\City;
use App\Models\Product;
use App\Models\ProductImage;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ProductDuplicationService
{
    /**
     * Ключ кэша для прогресса дублирования.
     */
    public static function cacheKey(int $userId): string
    {
        return "product_duplication:{$userId}";
    }

    public static function lockKey(int $userId): string
    {
        return "product_duplication_lock:{$userId}";
    }

    public static function validateTargets(int $sourceCityId, array $targetCityIds): array
    {
        validator(['source' => $sourceCityId, 'targets' => $targetCityIds], [
            'source' => ['required', 'integer', 'exists:cities,id'],
            'targets' => ['required', 'array', 'min:1'],
            'targets.*' => ['required', 'integer', 'distinct', 'exists:cities,id'],
        ])->validate();

        $targetCityIds = array_map('intval', $targetCityIds);
        if (in_array($sourceCityId, $targetCityIds, true)) {
            throw ValidationException::withMessages([
                'target_city_ids' => 'Город-источник нельзя выбрать для копирования.',
            ]);
        }

        return $targetCityIds;
    }

    // Keep accepting a single city for jobs queued before the update.
    public function duplicate(int $sourceCityId, int|array $targetCityId, array $categoryIds, int $userId): array
    {
        $targetCityIds = self::validateTargets($sourceCityId, (array) $targetCityId);
        $products = Product::query()
            ->whereHas('cities', fn ($q) => $q->where('cities.id', $sourceCityId))
            ->whereHas('categories', fn ($q) => $q->whereIn('categories.id', $categoryIds))
            ->with(['categories', 'tags', 'ingredients', 'images'])
            ->get();

        $progress = [
            'run_id' => Cache::get(self::cacheKey($userId))['run_id'] ?? null,
            'status' => 'in_progress',
            'total' => $products->count() * count($targetCityIds),
            'copied' => 0,
            'skipped' => 0,
            'current_city' => null,
            'cities' => [],
        ];
        $names = City::whereIn('id', $targetCityIds)->pluck('name', 'id');
        foreach ($targetCityIds as $cityId) {
            $progress['cities'][] = [
                'id' => $cityId, 'name' => $names[$cityId],
                'total' => $products->count(), 'copied' => 0, 'skipped' => 0,
            ];
        }
        $key = self::cacheKey($userId);
        Cache::put($key, $progress, now()->addHours(2));

        foreach ($targetCityIds as $index => $cityId) {
            $progress['current_city'] = $names[$cityId];
            Cache::put($key, $progress, now()->addHours(2));
            foreach ($products as $product) {
                // Serialize the existence check and creation across administrators.
                $copied = Cache::lock("product_copy:{$product->id}:{$cityId}", 1860)
                    ->block(10, function () use ($product, $cityId): bool {
                        $exists = Product::query()
                            ->where('source_product_id', $product->id)
                            ->whereHas('cities', fn ($q) => $q->where('cities.id', $cityId))
                            ->exists();
                        if ($exists) {
                            return false;
                        }
                        $this->copyProduct($product, $cityId);

                        return true;
                    });
                $counter = $copied ? 'copied' : 'skipped';
                $progress[$counter]++;
                $progress['cities'][$index][$counter]++;
                Cache::put($key, $progress, now()->addHours(2));
            }
        }

        $progress['status'] = 'completed';
        $progress['current_city'] = null;
        Cache::put($key, $progress, now()->addMinutes(10));

        return $progress;
    }

    private function copyProduct(Product $product, int $cityId): void
    {
        $createdPaths = [];
        try {
            DB::transaction(function () use ($product, $cityId, &$createdPaths) {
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
                $newProduct->cities()->attach($cityId);
                $newProduct->categories()->sync($product->categories->modelKeys());
                $newProduct->tags()->sync($product->tags->modelKeys());
                $ingredientData = [];
                foreach ($product->ingredients as $ingredient) {
                    $ingredientData[$ingredient->id] = ['quantity' => $ingredient->pivot->quantity];
                }
                $newProduct->ingredients()->sync($ingredientData);
                $this->duplicateImages($product, $newProduct, $createdPaths);
            });
        } catch (\Throwable $exception) {
            if ($createdPaths) {
                Storage::disk('public')->delete($createdPaths);
            }
            throw $exception;
        }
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

    private function duplicateImages(Product $source, Product $target, array &$createdPaths): void
    {
        $disk = Storage::disk('public');

        foreach ($source->images as $image) {
            if (! $image->image || ! $disk->exists($image->image)) {
                continue;
            }

            // Генерируем уникальное имя для копии
            $extension = pathinfo($image->image, PATHINFO_EXTENSION);
            $newPath = 'products/'.Str::uuid().'.'.$extension;

            $createdPaths[] = $newPath;
            if (! $disk->copy($image->image, $newPath)) {
                throw new \RuntimeException('Не удалось скопировать изображение товара.');
            }

            ProductImage::create([
                'product_id' => $target->id,
                'image' => $newPath,
                'sort_order' => $image->sort_order,
            ]);
        }
    }
}
