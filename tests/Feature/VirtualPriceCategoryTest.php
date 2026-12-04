<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\City;
use App\Models\Ingredient;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class VirtualPriceCategoryTest extends TestCase
{
    use RefreshDatabase;

    private City $city;
    private City $otherCity;

    protected function setUp(): void
    {
        parent::setUp();

        $this->city = City::create(['name' => 'Основной город', 'is_active' => true]);
        $this->otherCity = City::create(['name' => 'Другой город', 'is_active' => true]);

        foreach (range(1, 24) as $id) {
            Category::create([
                'name' => "Категория {$id}",
                'slug' => "category-{$id}",
                'is_active' => true,
            ]);
        }
    }

    public function test_price_category_returns_only_available_eligible_products_without_category_assignment(): void
    {
        $eligibleProduct = $this->createProduct('Подходящий букет', 3000);
        $overBudgetProduct = $this->createProduct('Дорогой букет', 3001);
        $excludedProduct = $this->createProduct('Исключённая категория', 2000, $this->city, 15);
        $otherCityProduct = $this->createProduct('Другой город', 2000, $this->otherCity);
        $inactiveProduct = $this->createProduct('Неактивный букет', 2000, $this->city, null, false);
        $productWithInactiveIngredient = $this->createProduct('Недоступный состав', 2000);
        $inactiveIngredient = Ingredient::create(['name' => 'Нет в наличии', 'is_active' => false]);
        $productWithInactiveIngredient->ingredients()->attach($inactiveIngredient->id, ['quantity' => 1]);

        $response = $this->getJson("/api/v1/products?category_id=5&city_id={$this->city->id}");

        $response->assertOk();
        $productIds = collect($response->json('data'))->pluck('id')->all();

        $this->assertSame([$eligibleProduct->id], $productIds);
        $this->assertNotContains($overBudgetProduct->id, $productIds);
        $this->assertNotContains($excludedProduct->id, $productIds);
        $this->assertNotContains($otherCityProduct->id, $productIds);
        $this->assertNotContains($inactiveProduct->id, $productIds);
        $this->assertNotContains($productWithInactiveIngredient->id, $productIds);
    }

    public function test_each_price_category_uses_its_configured_limit(): void
    {
        $products = [
            3000 => $this->createProduct('3000', 3000),
            3001 => $this->createProduct('3001', 3001),
            5000 => $this->createProduct('5000', 5000),
            5001 => $this->createProduct('5001', 5001),
            8000 => $this->createProduct('8000', 8000),
            8001 => $this->createProduct('8001', 8001),
            10000 => $this->createProduct('10000', 10000),
            10001 => $this->createProduct('10001', 10001),
        ];

        $categoryProducts = collect([3000, 5000, 8000, 10000])
            ->map(fn (int $price) => $this->createProduct("Товар категории 12 за {$price}", $price, $this->city, 12));

        $this->getJson("/api/v1/products?category_id=12&city_id={$this->city->id}")
            ->assertOk()
            ->assertJsonCount($categoryProducts->count(), 'data');

        foreach ([
            5 => ['max' => 3000],
            6 => ['min' => 3000, 'max' => 5000],
            7 => ['min' => 5000, 'max' => 8000],
            8 => ['min' => 8000, 'max' => 10000],
        ] as $categoryId => $range) {
            $response = $this->getJson("/api/v1/products?category_id={$categoryId}&city_id={$this->city->id}");

            $response->assertOk();
            $productIds = collect($response->json('data'))->pluck('id')->all();
            $expectedIds = collect($products)
                ->filter(fn (Product $product, int $price) => $price <= $range['max']
                    && (!isset($range['min']) || $price > $range['min']))
                ->pluck('id')
                ->all();

            $this->assertEqualsCanonicalizing($expectedIds, $productIds);
        }
    }

    private function createProduct(
        string $name,
        int $price,
        ?City $city = null,
        ?int $categoryId = null,
        bool $isActive = true,
    ): Product {
        $product = Product::create([
            'name' => $name,
            'price' => $price,
            'is_active' => $isActive,
        ]);

        $product->cities()->attach(($city ?? $this->city)->id);

        if ($categoryId !== null) {
            $product->categories()->attach($categoryId);
        }

        return $product;
    }
}
