<?php

namespace Tests\Feature;

use App\Models\City;
use App\Models\Order;
use App\Models\Product;
use App\Models\SiteSetting;
use App\Models\User;
use App\Services\BonusService;
use App\Services\EmailService;
use App\Services\EvotorService;
use App\Services\TelegramService;
use App\Services\YooKassaService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use YooKassa\Model\Payment\PaymentInterface;

class OnlineBonusTest extends TestCase
{
    use RefreshDatabase;

    public function test_promo_only_order_stores_final_item_amounts_with_bonuses_disabled(): void
    {
        $city = City::create(['name' => 'Казань']);
        $store = $city->stores()->create(['address' => 'Магазин']);
        $store->deliveryPeriods()->create(['time_range' => '10:00–12:00']);
        $product = Product::create(['name' => 'Букет', 'price' => '1000.00']);
        $product->cities()->attach($city);
        \App\Models\PromoCode::create(['code' => 'PROMO', 'discount_amount' => 100, 'is_active' => true]);
        $this->mock(TelegramService::class)->shouldReceive('sendNewOrderNotification')->once();

        $this->actingAs(User::factory()->create())->postJson('/api/v1/orders', [
            'payment_type' => 'on_delivery',
            'city_id' => $city->id,
            'store_id' => $store->id,
            'delivery_type' => 'pickup',
            'delivery_date' => now()->addDay()->toDateString(),
            'delivery_time' => '10:00–12:00',
            'items' => [['product_id' => $product->id, 'quantity' => 3]],
            'promo_code' => 'PROMO',
        ])->assertCreated()->assertJsonPath('order.total', 2900);

        $order = Order::firstOrFail();
        $item = $order->items()->sole();
        $this->assertSame(290000, $item->paid_kopecks);
        $this->assertSame(290000, array_sum(array_map(fn ($line) => $line['quantity'] * $line['unit_kopecks'], $item->paidUnits())));
        $this->assertCount(0, $order->bonusTransactions);
    }

    public function test_online_checkout_reserves_then_confirms_and_reverses_points_with_matching_receipt(): void
    {
        $settings = SiteSetting::create(['bonus_settings' => ['enabled' => true]]);
        $customer = User::factory()->create(['bonus_balance' => 1000]);
        $city = City::create(['name' => 'Казань']);
        $store = $city->stores()->create(['address' => 'Магазин', 'yookassa_shop_id' => '1234', 'yookassa_secret_key' => 'test']);
        $store->deliveryPeriods()->create(['time_range' => '10:00–12:00']);
        $product = Product::create(['name' => 'Букет', 'price' => '501.01']);
        $product->cities()->attach($city);
        $this->mock(TelegramService::class)->shouldReceive('sendNewOrderNotification')->once();
        $this->mock(EmailService::class)->shouldReceive('send')->once();
        $gateway = $this->mock(YooKassaService::class);
        $gateway->shouldReceive('createPayment')->once()->andReturn([
            'success' => true, 'payment_id' => 'verified-id', 'payment_url' => 'https://example.test/payment',
        ]);

        $payload = [
            'payment_type' => 'online',
            'city_id' => $city->id,
            'store_id' => $store->id,
            'delivery_type' => 'pickup',
            'delivery_date' => now()->addDay()->toDateString(),
            'delivery_time' => '10:00–12:00',
            'items' => [['product_id' => $product->id, 'quantity' => 3]],
            'bonus_points' => 100,
        ];

        $this->actingAs($customer);
        $this->postJson('/api/v1/bonuses/quote', $payload)->assertOk()
            ->assertJsonPath('maximum_spend_points', 751)
            ->assertJsonPath('earned_points', 70)
            ->assertJsonPath('total_kopecks', 140303);
        $this->postJson('/api/v1/orders', $payload)->assertCreated()
            ->assertJsonPath('order.total', 1403.03)
            ->assertJsonCount(2, 'order.bonuses');

        $order = Order::firstOrFail();
        $this->assertSame(1000, $customer->fresh()->bonus_balance);
        $this->assertSame(900, app(BonusService::class)->availableBalance($customer));
        $item = $order->items()->firstOrFail();
        $this->assertSame(140303, array_sum(array_map(fn ($line) => $line['quantity'] * $line['unit_kopecks'], $item->paidUnits())));
        $this->assertEquals(1403.03, app(EvotorService::class)->buildReceiptData($order)['receipt']['total']);

        $settings->update(['bonus_settings' => ['enabled' => false]]);
        $this->getJson('/api/v1/settings')->assertJsonPath('data.bonus_enabled', false)->assertJsonPath('data.bonus_welcome_points', 0);
        $this->postJson('/api/v1/bonuses/quote', $payload)->assertExactJson(['enabled' => false]);
        $this->getJson("/api/v1/orders/{$order->id}")->assertJsonMissingPath('order.bonuses');
        $this->postJson('/api/v1/orders', $payload)->assertUnprocessable()->assertJsonValidationErrors('bonus_points');

        $gateway->shouldReceive('parseWebhookNotification')->twice()->andReturn([
            'event' => 'payment.succeeded', 'payment_id' => 'verified-id', 'order_id' => $order->id, 'status' => 'succeeded',
        ]);
        $payment = \Mockery::mock(PaymentInterface::class);
        $payment->shouldReceive('getStatus')->andReturn('succeeded');
        $payment->shouldReceive('getAmount->getValue')->andReturn('1403.03');
        $payment->shouldReceive('getAmount->getCurrency')->andReturn('RUB');
        $payment->shouldReceive('getMetadata')->andReturn(new \YooKassa\Model\Metadata(['order_id' => (string) $order->id]));
        $gateway->shouldReceive('getPayment')->twice()->andReturn($payment);
        $this->withServerVariables(['REMOTE_ADDR' => '185.71.76.1']);
        $this->postJson('/api/v1/yookassa/webhook')->assertOk();
        $this->postJson('/api/v1/yookassa/webhook')->assertOk();
        $this->assertSame(900, $customer->fresh()->bonus_balance);

        $order->refresh()->update(['status' => 'completed']);
        $this->assertSame(970, $customer->fresh()->bonus_balance);
        $order->update(['status' => 'cancelled']);
        $this->assertSame(1000, $customer->fresh()->bonus_balance);
    }

    public function test_yandex_callback_uses_the_verified_order_and_releases_a_cancelled_reserve(): void
    {
        SiteSetting::create(['bonus_settings' => ['enabled' => true]]);
        $customer = User::factory()->create(['bonus_balance' => 1000]);
        $city = City::create(['name' => 'Казань']);
        $store = $city->stores()->create(['address' => 'Магазин']);
        $order = Order::create([
            'order_number' => '12345', 'store_id' => $store->id, 'city_id' => $city->id,
            'user_id' => $customer->id, 'payment_type' => 'yandex_pay', 'payment_status' => 'pending',
            'status' => 'new', 'total' => 900,
        ]);
        app(BonusService::class)->prepareOrder($order, 45, 100, 100000, 99900);
        $service = $this->partialMock(\App\Services\YandexPayService::class);
        $service->shouldReceive('getOrder')->once()->andReturn(['order' => [
            'orderId' => $order->order_number, 'paymentStatus' => 'CANCELLED', 'cart' => ['total' => ['amount' => '900.00']],
        ]]);
        $this->mock(TelegramService::class)->shouldReceive('sendOrderCancelledNotification')->once();
        $this->mock(EmailService::class)->shouldReceive('send')->once();

        $this->postJson('/api/v1/yandex-pay/webhook', [
            'event' => 'ORDER_STATUS_UPDATED',
            'order' => ['orderId' => $order->order_number, 'paymentStatus' => 'CANCELLED'],
        ])->assertOk();
        $this->assertSame('cancelled', $order->fresh()->status);
        $this->assertSame(1000, app(BonusService::class)->availableBalance($customer));
        $this->assertSame(['cancelled', 'cancelled'], $order->bonusTransactions()->get()->map(fn ($transaction) => $transaction->status->value)->all());
    }

    public function test_customer_bonus_api_uses_authenticated_identity_only(): void
    {
        SiteSetting::create(['bonus_settings' => ['enabled' => true]]);
        $customer = User::factory()->create(['bonus_balance' => 100]);
        $other = User::factory()->create(['bonus_balance' => 500]);
        $city = City::create(['name' => 'Казань']);
        $store = $city->stores()->create(['address' => 'Магазин']);
        $product = Product::create(['name' => 'Букет', 'price' => 1000]);
        $product->cities()->attach($city);
        $order = Order::create([
            'order_number' => '24680', 'store_id' => $store->id, 'city_id' => $city->id,
            'user_id' => $other->id, 'payment_type' => 'online', 'payment_status' => 'pending',
            'status' => 'new', 'total' => 900,
        ]);
        app(BonusService::class)->prepareOrder($order, 45, 100, 100000, 99900);
        $payload = [
            'user_id' => $other->id,
            'customer_phone' => $other->phone,
            'city_id' => $city->id,
            'items' => [['product_id' => $product->id, 'quantity' => 1]],
        ];

        $this->getJson('/api/v1/auth/profile')->assertUnauthorized();
        $this->postJson('/api/v1/bonuses/quote', $payload)
            ->assertOk()->assertJsonPath('available_points', 0)->assertJsonMissingPath('balance');
        $this->postJson('/api/v1/bonuses/quote', $payload + ['bonus_points' => 100])
            ->assertUnprocessable()->assertJsonValidationErrors('bonus_points');

        $this->actingAs($customer);
        $this->getJson("/api/v1/auth/profile?user_id={$other->id}")
            ->assertOk()->assertJsonPath('user.bonuses.balance', 100);
        $this->getJson("/api/v1/orders/{$order->id}")->assertForbidden()->assertJsonMissingPath('order.bonuses');
        $this->postJson('/api/v1/bonuses/quote', $payload)
            ->assertOk()->assertJsonPath('available_points', 100)->assertJsonPath('balance', 100);
        $this->postJson('/api/v1/bonuses/quote', $payload + ['bonus_points' => 200])
            ->assertUnprocessable()->assertJsonValidationErrors('bonus_points');
        $this->putJson('/api/v1/auth/profile', ['bonus_balance' => 5000])
            ->assertOk()->assertJsonPath('user.bonuses.balance', 100);
    }

    public function test_guest_registration_awards_once_without_authenticating_an_existing_account(): void
    {
        SiteSetting::create(['bonus_settings' => ['enabled' => true, 'welcome_enabled' => true, 'welcome_points' => 300]]);
        $this->getJson('/api/v1/settings')->assertOk()->assertJsonPath('data.bonus_welcome_points', 300);
        \Spatie\Permission\Models\Role::findOrCreate('customer', 'web');

        $registrations = app(\App\Services\GuestRegistrationService::class);
        $created = $registrations->registerOrFind('Покупатель', '+7(999)123-45-67', 'guest@example.test');

        $this->assertTrue($created['is_new']);
        $this->assertNotNull($created['token']);
        $this->assertSame(300, $created['user']->fresh()->bonus_balance);

        $existing = $registrations->registerOrFind('Покупатель', '+7(999)123-45-67', 'other-address@example.test');
        $this->assertFalse($existing['is_new']);
        $this->assertNull($existing['token']);
        $this->assertSame(300, $existing['user']->fresh()->bonus_balance);
        $this->assertCount(1, $existing['user']->bonusTransactions);
    }
}
