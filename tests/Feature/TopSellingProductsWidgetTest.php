<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Filament\Widgets\TopSellingProductsWidget;
use App\Models\City;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class TopSellingProductsWidgetTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_counts_units_and_excludes_new_cancelled_and_unsold_products(): void
    {
        $product = Product::create(['name' => 'Букет', 'price' => 1500, 'sale_price' => 1200]);
        $product->images()->create(['image' => 'products/bouquet.jpg', 'sort_order' => 0]);
        Product::create(['name' => 'Без продаж', 'price' => 100]);
        $this->sell($product, 3);
        $this->sell($product, 2, OrderStatus::PROCESSING);
        $this->sell($product, 100, OrderStatus::NEW);
        $this->sell($product, 100, OrderStatus::CANCELLED);

        $products = (new TopSellingProductsWidget())->productsQuery()->get();

        $this->assertCount(1, $products);
        $this->assertSame($product->id, $products->first()->id);
        $this->assertEquals(5, $products->first()->sold_quantity);
        $this->assertSame('1500.00', $products->first()->price);
        $this->assertSame('1200.00', $products->first()->sale_price);
        $this->assertSame('products/bouquet.jpg', $products->first()->images->first()->image);
    }

    public function test_it_returns_only_twenty_products_in_descending_sales_order(): void
    {
        $expected = [];
        for ($quantity = 1; $quantity <= 22; $quantity++) {
            $product = Product::create(['name' => "Товар {$quantity}", 'price' => 100]);
            $this->sell($product, $quantity);
            $expected[] = $product->id;
        }

        $products = (new TopSellingProductsWidget())->productsQuery()->get();

        $this->assertSame(array_slice(array_reverse($expected), 0, 20), $products->modelKeys());
    }

    public function test_city_administrator_only_sees_sales_from_their_city(): void
    {
        $city = City::create(['name' => 'Москва', 'slug' => 'moscow']);
        $otherCity = City::create(['name' => 'Казань', 'slug' => 'kazan']);
        $product = Product::create(['name' => 'Букет', 'price' => 100]);
        $otherProduct = Product::create(['name' => 'Другой букет', 'price' => 100]);
        $this->sell($product, 2, cityId: $city->id);
        $this->sell($product, 50, cityId: $otherCity->id);
        $this->sell($otherProduct, 100, cityId: $otherCity->id);

        Role::findOrCreate('city_admin', 'web');
        $user = User::factory()->create(['city_id' => $city->id]);
        $user->assignRole('city_admin');
        $this->actingAs($user);

        $products = (new TopSellingProductsWidget())->productsQuery()->get();

        $this->assertSame([$product->id], $products->modelKeys());
        $this->assertEquals(2, $products->first()->sold_quantity);
    }

    private function sell(
        Product $product,
        int $quantity,
        OrderStatus $status = OrderStatus::COMPLETED,
        ?int $cityId = null,
    ): void {
        $order = Order::create([
            'order_number' => Order::generateOrderNumber(),
            'status' => $status->value,
            'city_id' => $cityId,
        ]);
        $order->items()->create([
            'product_id' => $product->id,
            'product_name' => $product->name,
            'quantity' => $quantity,
            'price' => $product->price,
            'total' => $quantity * (float) $product->price,
        ]);
    }
}
