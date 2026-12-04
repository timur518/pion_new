<?php

namespace Tests\Feature;

use App\Http\Requests\Order\StoreOrderRequest;
use App\Models\City;
use App\Models\Order;
use App\Models\Product;
use App\Models\Store;
use App\Models\User;
use App\Services\EmailService;
use App\Services\TelegramService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class DeliveryPeriodAvailabilityTest extends TestCase
{
    use RefreshDatabase;

    private City $city;
    private Store $defaultStore;
    private Store $deliveryStore;
    private Product $product;
    private string $date;

    protected function setUp(): void
    {
        parent::setUp();

        $this->city = City::create(['name' => 'Тестовый город']);
        $this->defaultStore = $this->city->stores()->create(['address' => 'Первый магазин']);
        $this->deliveryStore = $this->city->stores()->create(['address' => 'Магазин доставки']);
        $this->deliveryStore->deliveryZones()->create([
            'name' => 'Зона второго магазина',
            'polygon_coordinates' => [[55, 37], [55, 38], [56, 38], [56, 37]],
            'delivery_cost' => 300,
        ]);
        $this->product = Product::create(['name' => 'Букет', 'price' => 1000]);
        $this->product->cities()->attach($this->city);
        $this->date = now()->addDay()->toDateString();

        $this->mock(TelegramService::class)->shouldReceive('sendNewOrderNotification')->byDefault();
    }

    public function test_quote_and_order_use_the_store_serving_the_address(): void
    {
        $this->defaultStore->deliveryPeriods()->create(['time_range' => '10:00–12:00', 'order_limit' => 1]);
        $this->deliveryStore->deliveryPeriods()->create(['time_range' => '10:00–12:00', 'order_limit' => 1]);
        $this->deliveryStore->deliveryPeriods()->create(['time_range' => '12:00–14:00', 'sort_order' => 1]);
        $this->actingAs(User::factory()->create());

        $this->postJson('/api/v1/delivery/calculate', [
            'store_id' => $this->defaultStore->id,
            'latitude' => 55.5,
            'longitude' => 37.5,
            'subtotal' => 1000,
        ])->assertOk()->assertJsonPath('data.store_id', $this->deliveryStore->id);

        $payload = $this->orderPayload([
            'expected_delivery_store_id' => $this->deliveryStore->id,
            'delivery_address' => 'Тестовый адрес',
            'delivery_latitude' => 55.5,
            'delivery_longitude' => 37.5,
        ]);
        $this->postJson('/api/v1/orders', [...$payload, 'expected_delivery_store_id' => $this->defaultStore->id])
            ->assertUnprocessable()->assertJsonPath('code', 'delivery_store_changed');
        $this->postJson('/api/v1/orders', $payload)->assertCreated()->assertJsonPath('order.store_id', $this->deliveryStore->id);
        $this->postJson('/api/v1/orders', $payload)->assertUnprocessable()->assertJsonPath('code', 'delivery_period_full');
        $this->assertDatabaseCount('orders', 1);

        $this->getJson($this->periodsUrl($this->deliveryStore, $this->date))
            ->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.time_range', '12:00–14:00');
        $this->getJson($this->periodsUrl($this->defaultStore, $this->date))
            ->assertOk()->assertJsonCount(1, 'data');
        $this->getJson($this->periodsUrl($this->deliveryStore, now()->addDays(2)->toDateString()))
            ->assertOk()->assertJsonCount(2, 'data');

        Order::firstOrFail()->update(['status' => 'cancelled']);
        $this->getJson($this->periodsUrl($this->deliveryStore, $this->date))->assertOk()->assertJsonCount(2, 'data');
        $this->postJson('/api/v1/orders', $payload)->assertCreated();
    }

    public function test_period_without_limit_remains_available_for_pickup_and_delivery_with_address_to_be_confirmed(): void
    {
        $this->defaultStore->deliveryPeriods()->create(['time_range' => '10:00–12:00']);
        $this->actingAs(User::factory()->create());

        $this->postJson('/api/v1/orders', $this->orderPayload(['delivery_type' => 'pickup']))
            ->assertCreated()->assertJsonPath('order.store_id', $this->defaultStore->id);
        $this->postJson('/api/v1/orders', $this->orderPayload())
            ->assertCreated()->assertJsonPath('order.store_id', $this->defaultStore->id);
        $this->getJson($this->periodsUrl($this->defaultStore, $this->date))
            ->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.time_range', '10:00–12:00');
    }

    public function test_pickup_setting_is_exposed_and_enforced_for_the_selected_store(): void
    {
        $this->deliveryStore->update(['pickup_disabled' => true]);
        $this->actingAs(User::factory()->create());

        $stores = $this->getJson("/api/v1/stores?city_id={$this->city->id}")
            ->assertOk()->json('data');
        $settings = array_column($stores, 'pickup_disabled', 'id');
        $this->assertFalse($settings[$this->defaultStore->id]);
        $this->assertTrue($settings[$this->deliveryStore->id]);

        $this->getJson("/api/v1/stores/{$this->deliveryStore->id}")
            ->assertOk()->assertJsonPath('data.pickup_disabled', true);

        $this->postJson('/api/v1/orders', $this->orderPayload([
            'store_id' => $this->deliveryStore->id,
            'delivery_type' => 'pickup',
        ]))->assertUnprocessable()
            ->assertJsonPath('message', 'Самовывоз из выбранного магазина отключён');
        $this->assertDatabaseCount('orders', 0);

        $this->postJson('/api/v1/orders', $this->orderPayload(['delivery_type' => 'pickup']))
            ->assertCreated()->assertJsonPath('order.store_id', $this->defaultStore->id);
        $this->postJson('/api/v1/orders', $this->orderPayload(['store_id' => $this->deliveryStore->id]))
            ->assertCreated()->assertJsonPath('order.store_id', $this->deliveryStore->id);
    }

    public function test_today_still_applies_lead_time_before_filtering_for_capacity(): void
    {
        $this->travelTo(now()->setTime(9, 0));
        $this->defaultStore->update(['min_delivery_time_minutes' => 90]);
        $this->defaultStore->deliveryPeriods()->create(['time_range' => '10:00-11:00']);
        $this->defaultStore->deliveryPeriods()->create(['time_range' => '11:00-12:00', 'order_limit' => 1]);
        $this->defaultStore->deliveryPeriods()->create(['time_range' => '12:00-13:00']);
        Order::create([
            'order_number' => '20001',
            'store_id' => $this->defaultStore->id,
            'delivery_date' => now()->toDateString(),
            'delivery_time' => '11:00-12:00',
        ]);

        $this->getJson($this->periodsUrl($this->defaultStore, now()->toDateString()))
            ->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.time_range', '12:00-13:00');
    }

    public function test_full_period_rejects_guest_order_without_sending_registration_notifications(): void
    {
        $this->defaultStore->deliveryPeriods()->create(['time_range' => '10:00–12:00', 'order_limit' => 1]);
        Order::create([
            'order_number' => '20001',
            'store_id' => $this->defaultStore->id,
            'city_id' => $this->city->id,
            'delivery_date' => $this->date,
            'delivery_time' => '10:00–12:00',
            'delivery_type' => 'pickup',
        ]);
        Role::findOrCreate('customer', 'web');
        $this->mock(EmailService::class)->shouldNotReceive('send');
        $this->app->make(TelegramService::class)->shouldNotReceive('sendNewUserRegistrationNotification');
        $this->app->bind(StoreOrderRequest::class, fn () => new class extends StoreOrderRequest
        {
            public function rules(): array
            {
                return [...parent::rules(), 'customer_email' => ['required', 'email:rfc']];
            }
        });

        $this->postJson('/api/v1/orders', $this->orderPayload([
            'customer_name' => 'Покупатель',
            'customer_phone' => '+7(999)123-45-67',
            'customer_email' => 'customer@example.test',
        ]))->assertUnprocessable()->assertJsonPath('code', 'delivery_period_full');

        $this->assertDatabaseMissing('users', ['email' => 'customer@example.test']);
        $this->assertDatabaseCount('orders', 1);
    }

    private function orderPayload(array $overrides = []): array
    {
        return [
            'payment_type' => 'on_delivery',
            'store_id' => $this->defaultStore->id,
            'city_id' => $this->city->id,
            'delivery_type' => 'delivery',
            'delivery_address' => 'Уточнить у получателя',
            'delivery_date' => $this->date,
            'delivery_time' => '10:00–12:00',
            'items' => [['product_id' => $this->product->id, 'quantity' => 1]],
            ...$overrides,
        ];
    }

    private function periodsUrl(Store $store, string $date): string
    {
        return "/api/v1/stores/{$store->id}/delivery-periods?date={$date}";
    }
}
