<?php

namespace Tests\Feature;

use App\Enums\PaymentType;
use App\Filament\Resources\Orders\OrderResource;
use App\Filament\Resources\Orders\Pages\ListOrders;
use App\Models\City;
use App\Models\Order;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class OfflineSalesTest extends TestCase
{
    use RefreshDatabase;

    public function test_offline_sales_are_separate_and_keep_the_city_scope(): void
    {
        $city = City::create(['name' => 'Казань']);
        $store = $city->stores()->create(['address' => 'Тестовый магазин']);
        $otherCity = City::create(['name' => 'Ижевск']);
        $admin = User::factory()->create(['city_id' => $city->id]);
        $admin->assignRole(Role::findOrCreate('city_admin', 'web'));
        foreach (['ViewAny:Order', 'View:Order'] as $permission) {
            $admin->givePermissionTo(Permission::findOrCreate($permission, 'web'));
        }

        $attributes = ['store_id' => $store->id, 'city_id' => $city->id, 'status' => 'processing'];
        $online = Order::create($attributes + ['order_number' => '1001', 'payment_type' => PaymentType::ONLINE->value]);
        $offline = Order::create($attributes + ['order_number' => '1002', 'payment_type' => PaymentType::OFFLINE_SALE->value]);
        $offlineCancelled = Order::create([
            ...$attributes, 'order_number' => '1003', 'status' => 'cancelled', 'payment_type' => PaymentType::OFFLINE_SALE->value,
        ]);
        $onlineCancelled = Order::create([
            ...$attributes, 'order_number' => '1004', 'status' => 'cancelled', 'payment_type' => PaymentType::ONLINE->value,
        ]);
        $otherOffline = Order::create([
            'order_number' => '1005', 'city_id' => $otherCity->id, 'payment_type' => PaymentType::OFFLINE_SALE->value,
        ]);

        $this->actingAs($admin);
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        Filament::bootCurrentPanel();

        Livewire::test(ListOrders::class)
            ->assertSee('Офлайн-продажи')
            ->assertCanSeeTableRecords([$online, $onlineCancelled])
            ->assertCanNotSeeTableRecords([$offline, $offlineCancelled, $otherOffline])
            ->set('activeTab', 'in_progress')
            ->assertCanSeeTableRecords([$online])
            ->assertCanNotSeeTableRecords([$onlineCancelled, $offline, $offlineCancelled])
            ->set('activeTab', 'cancelled')
            ->assertCanSeeTableRecords([$onlineCancelled])
            ->assertCanNotSeeTableRecords([$online, $offline, $offlineCancelled])
            ->set('activeTab', 'offline_sales')
            ->assertCanSeeTableRecords([$offline, $offlineCancelled])
            ->assertCanNotSeeTableRecords([$online, $onlineCancelled, $otherOffline]);

        $this->assertSame('1', OrderResource::getNavigationBadge());
        $this->get(OrderResource::getUrl('view', ['record' => $offline]))
            ->assertOk()->assertSee('Офлайн-продажа');
    }

    public function test_offline_sale_cannot_be_submitted_as_site_checkout_payment_type(): void
    {
        $this->actingAs(User::factory()->create())
            ->postJson('/api/v1/orders', ['payment_type' => PaymentType::OFFLINE_SALE->value])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('payment_type');

        $this->assertDatabaseCount('orders', 0);
    }
}
