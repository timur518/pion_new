<?php

namespace App\Services;

use App\Models\City;
use App\Models\Product;
use App\Models\SiteSetting;
use App\Models\Store;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class YandexYmlService
{
    /**
     * Генерация YML-файлов для всех активных городов
     */
    public function generateAllCityFeeds(): array
    {
        $results = [];
        $cities = City::where('is_active', true)->get();

        foreach ($cities as $city) {
            $results[$city->id] = $this->generateCityFeed($city);
        }

        return $results;
    }

    /**
     * Генерация YML-файла для конкретного города
     */
    public function generateCityFeed(City $city): bool
    {
        try {
            // Получаем товары для города
            $products = Product::query()
                ->where('is_active', true)
                ->whereHas('cities', function ($q) use ($city) {
                    $q->where('cities.id', $city->id);
                })
                ->with(['categories', 'images'])
                ->get();

            // Получаем магазин для города
            $store = Store::where('city_id', $city->id)
                ->where('is_active', true)
                ->first();

            if (!$store) {
                \Log::warning("No active store found for city: {$city->name}");
                return false;
            }

            // Генерируем XML
            $xml = $this->buildYmlXml($city, $store, $products);

            // Сохраняем файл
            $filename = $this->getFilename($city);
            $filepath = "exports/{$filename}";
            $fullPath = Storage::disk('public')->path($filepath);

            \Log::info("Attempting to write file", [
                'city' => $city->name,
                'filename' => $filename,
                'full_path' => $fullPath,
                'exists_before' => Storage::disk('public')->exists($filepath),
                'is_writable' => is_writable(dirname($fullPath)),
                'file_writable' => file_exists($fullPath) ? is_writable($fullPath) : 'file does not exist',
            ]);

            // Пытаемся удалить старый файл если он существует
            if (Storage::disk('public')->exists($filepath)) {
                \Log::info("Deleting old file before write", ['filepath' => $filepath]);
                Storage::disk('public')->delete($filepath);
            }

            $result = Storage::disk('public')->put($filepath, $xml);

            \Log::info("File write result", [
                'city' => $city->name,
                'result' => $result,
                'exists_after' => Storage::disk('public')->exists($filepath),
                'size' => Storage::disk('public')->exists($filepath) ? Storage::disk('public')->size($filepath) : 0,
                'modified' => Storage::disk('public')->exists($filepath) ? date('Y-m-d H:i:s', Storage::disk('public')->lastModified($filepath)) : 'N/A',
            ]);

            \Log::info("YML feed generated for city: {$city->name}");
            return true;

        } catch (\Exception $e) {
            \Log::error("Error generating YML for city {$city->name}: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Построение XML для YML-файла
     */
    protected function buildYmlXml(City $city, Store $store, $products): string
    {
        $xml = new \SimpleXMLElement('<?xml version="1.0" encoding="UTF-8"?><yml_catalog/>');
        $xml->addAttribute('date', now()->format('Y-m-d H:i'));

        // Секция shop
        $shop = $xml->addChild('shop');

        // Получаем настройки сайта для бренда
        $settings = SiteSetting::first();
        $siteBrand = $settings?->site_brand ?? 'Цветочный магазин';

        // Основная информация о магазине
        $shop->addChild('name', htmlspecialchars($siteBrand));
        $shop->addChild('company', htmlspecialchars($store->legal_name ?? $siteBrand));
        $shop->addChild('url', url('/'));

        // Валюты
        $currencies = $shop->addChild('currencies');
        $currency = $currencies->addChild('currency');
        $currency->addAttribute('id', 'RUB');
        $currency->addAttribute('rate', '1');

        // Категории
        $categories = $shop->addChild('categories');
        $categoryMap = [];

        foreach ($products as $product) {
            foreach ($product->categories as $category) {
                if (!isset($categoryMap[$category->id])) {
                    $cat = $categories->addChild('category', htmlspecialchars($category->name));
                    $cat->addAttribute('id', $category->id);
                    $categoryMap[$category->id] = true;
                }
            }
        }

        // Товары
        $offers = $shop->addChild('offers');

        foreach ($products as $product) {
            $this->addProductOffer($offers, $product, $store);
        }

        return $this->formatXml($xml->asXML());
    }

    /**
     * Добавление товара в XML
     */
    protected function addProductOffer($offers, Product $product, Store $store): void
    {
        $offer = $offers->addChild('offer');
        $offer->addAttribute('id', $product->id);
        $offer->addAttribute('available', 'true');

        // Название
        $offer->addChild('name', htmlspecialchars($product->name));

        // URL товара (обязательное поле для Яндекс.Маркет и Яндекс.Директ)
        $productUrl = $this->generateProductUrl($product);
        $offer->addChild('url', htmlspecialchars($productUrl));

        // Цена (используем sale_price если есть, иначе price)
        $price = $product->sale_price ?? $product->price;
        $offer->addChild('price', number_format($price, 2, '.', ''));

        // Старая цена (если есть скидка)
        if ($product->sale_price) {
            $offer->addChild('oldprice', number_format($product->price, 2, '.', ''));
        }

        // Валюта
        $offer->addChild('currencyId', 'RUB');

        // Категория (берем первую)
        if ($product->categories->isNotEmpty()) {
            $offer->addChild('categoryId', $product->categories->first()->id);
        }

        // Изображения
        if ($product->images->isNotEmpty()) {
            foreach ($product->images->take(10) as $image) {
                $imageUrl = url(Storage::disk('public')->url($image->image));
                $offer->addChild('picture', htmlspecialchars($imageUrl));
            }
        }

        // Описание
        if ($product->description) {
            $description = strip_tags($product->description);
            $offer->addChild('description', htmlspecialchars($description));
        }

        // Параметры
        if ($product->width) {
            $param = $offer->addChild('param', $product->width);
            $param->addAttribute('name', 'Ширина');
            $param->addAttribute('unit', 'см');
        }

        if ($product->height) {
            $param = $offer->addChild('param', $product->height);
            $param->addAttribute('name', 'Высота');
            $param->addAttribute('unit', 'см');
        }
    }

    /**
     * Генерация URL товара для фронтенда
     * Формат: /:categorySlug/:productId
     */
    protected function generateProductUrl(Product $product): string
    {
        // Берем первую категорию для формирования URL
        $categorySlug = 'products'; // Значение по умолчанию

        if ($product->categories->isNotEmpty()) {
            $firstCategory = $product->categories->first();
            $categorySlug = $firstCategory->slug ?? Str::slug($firstCategory->name);
        }

        return url("/{$categorySlug}/{$product->id}");
    }

    /**
     * Форматирование XML для читаемости
     */
    protected function formatXml(string $xml): string
    {
        $dom = new \DOMDocument('1.0', 'UTF-8');
        $dom->preserveWhiteSpace = false;
        $dom->formatOutput = true;
        $dom->loadXML($xml);
        return $dom->saveXML();
    }

    /**
     * Получить имя файла для города
     */
    public function getFilename(City $city): string
    {
        $slug = \Illuminate\Support\Str::slug($city->name);
        return "yandex-market-{$slug}.xml";
    }

    /**
     * Получить URL файла для города
     */
    public function getFileUrl(City $city): string
    {
        $filename = $this->getFilename($city);
        return url(Storage::disk('public')->url("exports/{$filename}"));
    }

    /**
     * Получить список всех сгенерированных файлов с информацией
     */
    public function getAvailableFeeds(): array
    {
        $files = Storage::disk('public')->files('exports');
        $feeds = [];

        foreach ($files as $file) {
            if (str_ends_with($file, '.xml') && str_starts_with(basename($file), 'yandex-market-')) {
                $feeds[] = [
                    'filename' => basename($file),
                    'path' => $file,
                    'url' => Storage::disk('public')->url($file),
                    'full_url' => url(Storage::disk('public')->url($file)),
                    'size' => Storage::disk('public')->size($file),
                    'updated_at' => Storage::disk('public')->lastModified($file),
                ];
            }
        }

        return $feeds;
    }

    /**
     * Удалить старые файлы
     */
    public function cleanOldFeeds(): void
    {
        $files = Storage::disk('public')->files('exports');

        foreach ($files as $file) {
            if (str_ends_with($file, '.xml') && str_starts_with(basename($file), 'yandex-market-')) {
                Storage::disk('public')->delete($file);
            }
        }
    }
}

