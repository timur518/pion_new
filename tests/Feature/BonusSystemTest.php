<?php

namespace Tests\Feature;

use App\Enums\BonusTransactionStatus;
use App\Filament\Pages\BonusSettings;
use App\Filament\Pages\BonusTerminal;
use App\Filament\Pages\SiteSettings;
use App\Filament\RelationManagers\BonusTransactionsRelationManager;
use App\Filament\Resources\Orders\OrderResource;
use App\Filament\Resources\Orders\Pages\ViewOrder;
use App\Filament\Resources\Users\Pages\EditUser;
use App\Filament\Resources\Users\Pages\ListUsers;
use App\Filament\Resources\Users\Pages\ViewUser;
use App\Filament\Resources\Users\RelationManagers\OrdersRelationManager;
use App\Filament\Resources\Users\Widgets\BonusOverview;
use App\Models\City;
use App\Models\Order;
use App\Models\SiteSetting;
use App\Models\User;
use App\Policies\UserPolicy;
use App\Services\BonusService;
use BezhanSalleh\FilamentShield\Facades\FilamentShield;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class BonusSystemTest extends TestCase
{
    use RefreshDatabase;

    public function test_migration_resumes_after_partial_schema_creation(): void
    {
        Schema::table('bonus_transactions', function (Blueprint $table) {
            $table->dropForeign(['order_id']);
            $table->dropForeign(['store_id']);
            $table->dropForeign(['actor_id']);
            $table->dropIndex(['user_id']);
            $table->dropIndex(['order_id']);
            $table->dropIndex(['user_id', 'status']);
            $table->dropUnique(['operation_key']);
        });

        $customer = User::factory()->create();
        DB::table('bonus_transactions')->insert([
            'user_id' => $customer->id,
            'operation' => 'credit',
            'status' => 'pending',
            'points' => 100,
            'reason' => 'Существующая запись',
        ]);

        $migration = require database_path('migrations/2026_12_04_000005_create_bonus_system.php');
        $migration->up();
        $migration->up();

        $this->assertDatabaseHas('bonus_transactions', ['user_id' => $customer->id, 'points' => 100]);
        $this->assertEqualsCanonicalizing(
            [['user_id'], ['order_id'], ['store_id'], ['actor_id']],
            array_column(Schema::getForeignKeys('bonus_transactions'), 'columns'),
        );
        $this->assertTrue(Schema::hasIndex('bonus_transactions', ['operation_key'], 'unique'));
        $this->assertTrue(Schema::hasIndex('bonus_transactions', ['user_id', 'status']));
    }

    public function test_order_reservations_cancellations_and_retries_update_balance_once(): void
    {
        $settings = SiteSetting::create(['bonus_settings' => ['enabled' => true]]);
        $customer = User::factory()->create();
        $actor = User::factory()->create();
        $service = app(BonusService::class);
        $order = Order::create(['order_number' => '001', 'user_id' => $customer->id]);
        $this->assertSame(0, $customer->fresh()->bonus_balance);

        $service->adjustManually($customer, $actor, 400, 'Корректировка', 'credit');
        $service->adjustManually($customer, $actor, 400, 'Корректировка', 'credit');
        $service->prepareOrder($order, 120, 300, 150000, 90000);
        $service->prepareOrder($order, 120, 300, 150000, 90000);

        $this->assertSame(400, $customer->fresh()->bonus_balance);
        $this->assertSame(100, $service->availableBalance($customer));
        $this->assertCount(2, $order->bonusTransactions()->get());

        try {
            $service->adjustManually($customer, $actor, -101, 'Списание', 'blocked');
            $this->fail('Списание превысило доступный баланс.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('points', $exception->errors());
        }
        $this->assertDatabaseMissing('bonus_transactions', ['operation_key' => 'blocked']);

        $settings->update(['bonus_settings' => ['enabled' => false]]);
        $service->confirmOrderPayment($order);
        $service->confirmOrderPayment($order);
        $this->assertSame(100, $customer->fresh()->bonus_balance);
        $service->completeOrder($order);
        $this->assertSame(220, $customer->fresh()->bonus_balance);
        $service->cancelOrder($order);
        $service->cancelOrder($order);
        $this->assertSame(400, $customer->fresh()->bonus_balance);
        $this->assertSame(2, $order->bonusTransactions()->where('status', BonusTransactionStatus::Cancelled->value)->count());
    }

    public function test_earnings_are_based_on_eligible_paid_amounts_and_limits_round_down(): void
    {
        $settings = SiteSetting::create(['bonus_settings' => [
            'enabled' => true, 'earn_percent' => 5, 'minimum_spend_points' => 1,
        ]]);
        $customer = User::factory()->create();
        $service = app(BonusService::class);
        $service->adjustManually($customer, $customer, 900, 'Корректировка', 'balance');
        $items = [['paid_kopecks' => 150099, 'on_sale' => false], ['paid_kopecks' => 50000, 'on_sale' => true]];

        $this->assertSame(75, $service->calculateEarnings($items, 30000));
        $this->assertSame(0, $service->calculateEarnings($items, 30000, true));
        $this->assertSame(430, $service->spendingLimit($customer, 170099, 43099));

        $settings->update(['bonus_settings' => [
            ...$settings->bonus_settings, 'earn_on_delivery' => true, 'earn_on_sale_items' => true, 'earn_with_promo' => true,
        ]]);
        $this->assertSame(115, $service->calculateEarnings($items, 30000, true));
        $this->assertSame(850, $service->spendingLimit($customer, 170099, 100000));
        $this->assertSame(0, $service->spendingLimit($customer, 170099, 100000, true));
    }

    public function test_bonus_settings_can_be_configured_in_the_admin_panel(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole(Role::findOrCreate('super_admin', 'web'));
        $this->actingAs($admin);
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        Filament::bootCurrentPanel();

        Livewire::test(BonusSettings::class)
            ->assertSet('data.enabled', false)
            ->set('data.enabled', true)
            ->set('data.earn_percent', '7.50')
            ->call('save')
            ->assertHasNoFormErrors();

        $permission = array_key_first(FilamentShield::getPages()[SiteSettings::class]['permissions'] ?? []);
        if ($permission) {
            $admin->givePermissionTo(Permission::findOrCreate($permission, 'web'));
        }

        Livewire::test(SiteSettings::class)
            ->assertFormFieldDoesNotExist('bonus_settings.enabled')
            ->set('data.bonus_settings.enabled', false)
            ->call('save')
            ->assertHasNoFormErrors();

        $settings = app(BonusService::class)->settings();
        $this->assertTrue($settings['enabled']);
        $this->assertEquals(7.5, $settings['earn_percent']);
        $this->assertFalse($settings['earn_on_delivery']);
    }

    public function test_bonus_settings_require_panel_access_and_a_dedicated_permission(): void
    {
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        Filament::bootCurrentPanel();
        SiteSetting::create(['bonus_settings' => ['enabled' => false]]);

        $permission = array_key_first(FilamentShield::getPages()[BonusSettings::class]['permissions']);
        $this->assertSame('View:BonusSettings', $permission);
        $permission = Permission::findOrCreate($permission, 'web');
        $cityRole = Role::findOrCreate('city_admin', 'web');
        $cityAdmin = User::factory()->create();
        $cityAdmin->assignRole($cityRole);
        $this->actingAs($cityAdmin);

        $this->get(BonusSettings::getUrl())->assertForbidden();
        $cityRole->givePermissionTo($permission);
        $cityAdmin->unsetRelation('roles');
        $this->get(BonusSettings::getUrl())->assertOk();

        $page = Livewire::test(BonusSettings::class)
            ->set('data.enabled', true)
            ->call('save')
            ->assertHasNoFormErrors();
        $this->assertTrue(app(BonusService::class)->settings()['enabled']);

        $cityRole->revokePermissionTo($permission);
        $cityAdmin->unsetRelation('roles');
        $page->call('save')->assertForbidden();

        $customer = User::factory()->create();
        $customer->assignRole(Role::findOrCreate('customer', 'web'));
        $customer->givePermissionTo($permission);
        $this->actingAs($customer);
        $this->get(BonusSettings::getUrl())->assertForbidden();
    }

    public function test_admin_can_adjust_bonus_balance_and_check_the_terminal(): void
    {
        SiteSetting::create(['bonus_settings' => ['enabled' => true]]);
        $city = City::create(['name' => 'Казань']);
        $admin = User::factory()->create(['city_id' => $city->id]);
        $admin->assignRole(Role::findOrCreate('city_admin', 'web'));
        foreach (['ViewAny:User', 'View:User', 'Update:User', 'ViewAny:Order', 'View:Order'] as $permission) {
            $admin->givePermissionTo(Permission::findOrCreate($permission, 'web'));
        }

        $customer = User::factory()->create(['city_id' => $city->id, 'phone' => '8 960 555 22 11']);
        $customer->assignRole(Role::findOrCreate('customer', 'web'));
        $this->actingAs($admin);
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        Filament::bootCurrentPanel();

        Livewire::test(ListUsers::class)->assertSeeLivewire(BonusOverview::class);
        $settings = SiteSetting::query()->firstOrFail();
        $settings->update(['bonus_settings' => ['enabled' => false]]);
        $credit = TestAction::make('credit_bonus_points')->schemaComponent('user_bonus', 'content');
        Livewire::test(EditUser::class, ['record' => $customer->id])
            ->assertDontSee('Бонусная система выключена.')
            ->assertActionDoesNotExist($credit);
        $this->assertSame(0, $customer->fresh()->bonus_balance);

        $admin->givePermissionTo(Permission::findByName(UserPolicy::CREDIT_BONUS, 'web'));
        Livewire::test(EditUser::class, ['record' => $customer->id])
            ->assertSeeLivewire(BonusTransactionsRelationManager::class)
            ->assertActionEnabled($credit)
            ->callAction($credit, data: [
                'points' => 600, 'reason' => 'Подарок', 'request_id' => '67372d13-bfb1-4087-92ec-dcdc4b0112b9',
            ])
            ->assertHasNoActionErrors()
            ->assertSee('600 Б');

        $debit = TestAction::make('debit_bonus_points')->schemaComponent('user_bonus', 'infolist');
        $admin->revokePermissionTo(UserPolicy::CREDIT_BONUS);
        $admin->revokePermissionTo('Update:User');
        $admin->givePermissionTo(Permission::findByName(UserPolicy::DEBIT_BONUS, 'web'));
        Livewire::test(ViewUser::class, ['record' => $customer->id])
            ->assertSeeLivewire(BonusTransactionsRelationManager::class)
            ->assertSee($customer->email)
            ->assertActionDoesNotExist(TestAction::make('credit_bonus_points')->schemaComponent('user_bonus', 'infolist'))
            ->assertActionEnabled($debit)
            ->callAction($debit, data: [
                'points' => 50, 'reason' => 'Корректировка', 'request_id' => '67372d13-bfb1-4087-92ec-dcdc4b0112ba',
            ])
            ->assertHasNoActionErrors()
            ->assertSee('550 Б');

        $this->assertEquals(550, $customer->fresh()->bonus_balance);
        $this->assertCount(2, $customer->bonusTransactions()->get());

        $order = Order::create(['order_number' => '101', 'user_id' => $customer->id, 'city_id' => $city->id, 'total' => 1350]);
        $otherOrder = Order::create(['order_number' => '102', 'user_id' => $admin->id, 'city_id' => $city->id, 'total' => 2000]);

        Livewire::test(ViewUser::class, ['record' => $customer->id])
            ->assertSeeLivewire(OrdersRelationManager::class);
        Livewire::test(OrdersRelationManager::class, ['ownerRecord' => $customer, 'pageClass' => ViewUser::class])
            ->assertCanSeeTableRecords([$order])
            ->assertCanNotSeeTableRecords([$otherOrder])
            ->assertSee(OrderResource::getUrl('view', ['record' => $order]), escape: false)
            ->assertSee('target="_blank"', escape: false);

        $admin->revokePermissionTo('View:Order');
        Livewire::test(ViewUser::class, ['record' => $customer->id])
            ->assertDontSee('История заказов');
        $admin->givePermissionTo('View:Order');

        $settings->update(['bonus_settings' => ['enabled' => true]]);
        Livewire::test(BonusTerminal::class)
            ->fillForm(['phone' => '+7 960 555 22 11', 'amount' => '1000.00'])
            ->call('checkBalance')
            ->assertHasNoFormErrors()
            ->assertSet('result.balance', 550)
            ->assertSet('result.orders_count', 1)
            ->assertSet('result.limit', 500);
        $this->assertCount(2, $customer->bonusTransactions()->get());

        Livewire::test(ListUsers::class)
            ->searchTable($customer->email)
            ->sortTable('orders_count')
            ->assertCanSeeTableRecords([$customer])
            ->assertCanNotSeeTableRecords([$admin])
            ->assertSee($customer->email)
            ->assertSee(\Illuminate\Support\Number::currency(1350, 'RUB', locale: 'ru'));
        $order->items()->create(['product_name' => 'Букет', 'quantity' => 1, 'price' => 1450, 'total' => 1450, 'paid_kopecks' => 135000]);
        app(BonusService::class)->prepareOrder($order, 0, 100, 145000, 144900);

        Livewire::test(ViewOrder::class, ['record' => $order->id])
            ->assertSet('activeRelationManager', '1')
            ->assertSeeLivewire(BonusTransactionsRelationManager::class)
            ->assertSee('Итог по позиции')
            ->assertSee('Оплата баллами')
            ->assertSee('100 Б');
        $this->assertCount(1, $order->bonusTransactions()->get());

        $otherOrder->update(['subtotal' => 2200, 'discount' => 200]);
        $legacyItem = $otherOrder->items()->create(['product_name' => 'Букет по промокоду', 'quantity' => 1, 'price' => 2200, 'total' => 2200]);
        Livewire::test(ViewOrder::class, ['record' => $otherOrder->id])
            ->assertSee('Итог по позиции')
            ->assertDontSee('Расчёт по скидке заказа')
            ->assertDontSee('Оплата баллами');
        $this->assertNull($legacyItem->fresh()->paid_kopecks);
    }
}
