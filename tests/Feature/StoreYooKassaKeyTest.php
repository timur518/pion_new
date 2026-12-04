<?php

namespace Tests\Feature;

use App\Filament\RelationManagers\ChangeHistoryRelationManager;
use App\Filament\Resources\ActivityLog\ActivityLogResource;
use App\Filament\Resources\Stores\Pages\EditStore;
use App\Filament\Resources\Stores\Pages\ViewStore;
use App\Models\City;
use App\Models\Store;
use App\Models\User;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class StoreYooKassaKeyTest extends TestCase
{
    use RefreshDatabase;

    public function test_saved_key_can_be_replaced_only_after_unlocking_with_the_pin(): void
    {
        $store = $this->makeStore('saved_yookassa_key');
        $unlock = TestAction::make('unlock_yookassa_secret_key')
            ->schemaComponent('yookassa_pin_actions', 'form');

        $edit = Livewire::test(EditStore::class, ['record' => $store->id])
            ->assertFormFieldIsDisabled('yookassa_secret_key')
            ->assertFormFieldIsVisible('yookassa_secret_key_pin')
            ->assertSee('Разблокировать')
            ->assertSet('data.yookassa_secret_key', 'saved_yookassa_key')
            ->set('data.yookassa_secret_key', 'unapproved_replacement')
            ->call('save', false)
            ->assertHasNoFormErrors();
        $this->assertSame('saved_yookassa_key', $store->fresh()->yookassa_secret_key);

        $edit->set('data.yookassa_secret_key_pin', '987')
            ->callAction($unlock)
            ->assertHasFormErrors(['yookassa_secret_key_pin'])
            ->assertFormFieldIsDisabled('yookassa_secret_key')
            ->set('data.yookassa_secret_key_pin', '0987')
            ->callAction($unlock)
            ->assertHasNoFormErrors()
            ->assertFormFieldIsEnabled('yookassa_secret_key')
            ->assertFormFieldIsHidden('yookassa_secret_key_pin')
            ->fillForm(['yookassa_secret_key' => 'approved_replacement'])
            ->call('save', false)
            ->assertHasNoFormErrors()
            ->assertFormFieldIsDisabled('yookassa_secret_key')
            ->assertSet('data.yookassa_secret_key', 'approved_replacement');

        $this->assertSame('approved_replacement', $store->fresh()->yookassa_secret_key);
        $history = $store->changeHistory()->pluck('properties')->toJson();
        $this->assertStringNotContainsString('saved_yookassa_key', $history);
        $this->assertStringNotContainsString('approved_replacement', $history);
    }

    public function test_first_key_can_be_set_without_a_pin(): void
    {
        $store = $this->makeStore();

        Livewire::test(EditStore::class, ['record' => $store->id])
            ->assertFormFieldIsEnabled('yookassa_secret_key')
            ->assertFormFieldIsHidden('yookassa_secret_key_pin')
            ->fillForm(['yookassa_secret_key' => 'first_key'])
            ->call('save', false)
            ->assertHasNoFormErrors()
            ->assertFormFieldIsDisabled('yookassa_secret_key');

        $this->assertSame('first_key', $store->fresh()->yookassa_secret_key);
    }

    public function test_store_history_shows_customer_and_system_entries_on_both_pages(): void
    {
        $store = $this->makeStore('saved_yookassa_key');
        $customer = User::factory()->create();
        $customer->assignRole(Role::findOrCreate('customer', 'web'));
        $customerEntry = activity()->performedOn($store)->causedBy($customer)->log('Customer update');
        $systemEntry = activity()->performedOn($store)->causedByAnonymous()->log('System update');
        $otherCity = City::create(['name' => 'Ижевск']);
        $otherStore = $otherCity->stores()->create(['address' => 'Другой магазин']);
        $otherEntry = activity()->performedOn($otherStore)->causedByAnonymous()->log('Other store update');

        Livewire::test(EditStore::class, ['record' => $store->id])
            ->assertSeeLivewire(ChangeHistoryRelationManager::class)
            ->fillForm(['address' => 'Новый адрес'])
            ->call('save', false)
            ->assertHasNoFormErrors();
        Livewire::test(ViewStore::class, ['record' => $store->id])
            ->assertSeeLivewire(ChangeHistoryRelationManager::class)
            ->assertFormFieldIsDisabled('yookassa_secret_key')
            ->assertFormFieldIsHidden('yookassa_secret_key_pin');

        $staffEntry = $store->changeHistory()->where('event', 'Updated')->sole();
        $history = Livewire::test(ChangeHistoryRelationManager::class, [
            'ownerRecord' => $store,
            'pageClass' => ViewStore::class,
        ])->assertCanSeeTableRecords([$staffEntry, $customerEntry, $systemEntry])
            ->assertCanNotSeeTableRecords([$otherEntry])
            ->assertTableActionVisible('open', $customerEntry);
        $description = $history->instance()->getTable()->getColumn('description')->record($staffEntry);
        $this->assertStringContainsString('Адрес: Адрес магазина → Новый адрес', $description->getTooltip()->toHtml());

        $this->get(ActivityLogResource::getUrl('view', ['record' => $customerEntry]))->assertOk();
        $this->get(ActivityLogResource::getUrl('view', ['record' => $otherEntry]))->assertForbidden();

        $viewer = User::factory()->create(['city_id' => $store->city_id]);
        $viewer->assignRole('city_admin');
        foreach (['View:Store', 'ViewAny:Store'] as $permission) {
            $viewer->givePermissionTo($permission);
        }
        $this->actingAs($viewer);

        Livewire::test(ViewStore::class, ['record' => $store->id])
            ->assertSet('data.yookassa_secret_key', null)
            ->assertSeeLivewire(ChangeHistoryRelationManager::class);
    }

    private function makeStore(?string $secretKey = null): Store
    {
        $city = City::create(['name' => 'Казань']);
        $store = $city->stores()->create(['address' => 'Адрес магазина', 'yookassa_secret_key' => $secretKey]);
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        $admin = User::factory()->create(['city_id' => $city->id]);
        $admin->assignRole(Role::findOrCreate('city_admin', 'web'));
        foreach (['Update:Store', 'View:Store', 'ViewAny:Store'] as $permission) {
            $admin->givePermissionTo(Permission::findOrCreate($permission, 'web'));
        }
        $this->actingAs($admin);
        Filament::bootCurrentPanel();

        return $store;
    }
}
