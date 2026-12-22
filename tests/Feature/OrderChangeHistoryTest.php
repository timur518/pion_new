<?php

namespace Tests\Feature;

use App\Filament\RelationManagers\ChangeHistoryRelationManager;
use App\Filament\Resources\ActivityLog\ActivityLogResource;
use App\Filament\Resources\Orders\Pages\EditOrder;
use App\Filament\Resources\Orders\Pages\ViewOrder;
use App\Models\City;
use App\Models\Order;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class OrderChangeHistoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_order_history_includes_customer_and_system_changes_for_the_current_order(): void
    {
        $city = City::create(['name' => 'Казань']);
        $otherCity = City::create(['name' => 'Ижевск']);
        $customer = User::factory()->create(['city_id' => $city->id]);
        $customer->assignRole(Role::findOrCreate('customer', 'web'));

        $this->actingAs($customer);
        $order = Order::create([
            'order_number' => '1001',
            'city_id' => $city->id,
            'user_id' => $customer->id,
        ]);
        $customerEntry = $order->changeHistory()->where('event', 'Created')->sole();
        $this->assertEquals($customer->id, $customerEntry->causer_id);

        auth()->guard()->forgetUser();
        $order->update(['status' => 'processing']);
        $systemEntry = $order->changeHistory()->where('event', 'Updated')->sole();
        $this->assertNull($systemEntry->causer_id);
        $otherOrder = Order::create(['order_number' => '1002', 'city_id' => $otherCity->id]);
        $otherEntry = $otherOrder->changeHistory()->where('event', 'Created')->sole();

        $admin = User::factory()->create(['city_id' => $city->id]);
        $admin->assignRole(Role::findOrCreate('city_admin', 'web'));
        foreach (['ViewAny:Order', 'View:Order', 'Update:Order'] as $permission) {
            $admin->givePermissionTo(Permission::findOrCreate($permission, 'web'));
        }

        Filament::setCurrentPanel(Filament::getPanel('admin'));
        $this->actingAs($admin);
        Filament::bootCurrentPanel();

        Livewire::test(ViewOrder::class, ['record' => $order->id])
            ->set('activeRelationManager', '0')
            ->assertSeeLivewire(ChangeHistoryRelationManager::class);

        Livewire::test(EditOrder::class, ['record' => $order->id])
            ->assertSeeLivewire(ChangeHistoryRelationManager::class);

        $history = Livewire::test(ChangeHistoryRelationManager::class, [
            'ownerRecord' => $order,
            'pageClass' => ViewOrder::class,
        ])->assertCanSeeTableRecords([$customerEntry, $systemEntry])
            ->assertCanNotSeeTableRecords([$otherEntry])
            ->assertTableActionVisible('open', $customerEntry)
            ->assertTableActionVisible('open', $systemEntry);
        $description = $history->instance()->getTable()->getColumn('description')->record($systemEntry);
        $this->assertStringContainsString('Статус:', $description->getTooltip()->toHtml());

        $this->get(ActivityLogResource::getUrl('view', ['record' => $customerEntry]))->assertOk();
        $this->get(ActivityLogResource::getUrl('view', ['record' => $systemEntry]))->assertOk();
        $this->get(ActivityLogResource::getUrl('view', ['record' => $otherEntry]))->assertForbidden();
        $this->get(ActivityLogResource::getUrl('index'))->assertForbidden();
    }
}
