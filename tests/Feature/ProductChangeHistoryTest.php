<?php

namespace Tests\Feature;

use App\Filament\RelationManagers\ChangeHistoryRelationManager;
use App\Filament\Resources\ActivityLog\ActivityLogResource;
use App\Filament\Resources\Products\Pages\EditProduct;
use App\Filament\Resources\Products\Pages\ViewProduct;
use App\Filament\Resources\Products\ProductResource;
use App\Models\Category;
use App\Models\City;
use App\Models\Product;
use App\Models\PromoCode;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class ProductChangeHistoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_product_history_uses_the_activity_log_and_respects_city_access(): void
    {
        $city = City::create(['name' => 'Казань']);
        $otherCity = City::create(['name' => 'Ижевск']);
        $category = Category::create(['name' => 'Букеты']);
        $product = Product::create(['name' => 'Букет', 'price' => 1000, 'description' => '<p>Описание букета</p>']);
        $product->categories()->attach($category);
        $product->cities()->attach($city);
        $otherProduct = Product::create(['name' => 'Другой букет', 'price' => 2000]);
        $otherProduct->cities()->attach($otherCity);
        $promoCode = PromoCode::create(['code' => 'PROMO']);

        $admin = User::factory()->create(['city_id' => $city->id]);
        $admin->assignRole(Role::findOrCreate('city_admin', 'web'));
        foreach (['ViewAny:Product', 'View:Product', 'Update:Product'] as $permission) {
            $admin->givePermissionTo(Permission::findOrCreate($permission, 'web'));
        }
        $customer = User::factory()->create();
        $customer->assignRole(Role::findOrCreate('customer', 'web'));

        Filament::setCurrentPanel(Filament::getPanel('admin'));
        $this->actingAs($admin);
        Filament::bootCurrentPanel();

        Livewire::test(EditProduct::class, ['record' => $product->id])
            ->assertSeeLivewire(ChangeHistoryRelationManager::class)
            ->fillForm(['price' => 1200])
            ->call('save')
            ->assertHasNoFormErrors();
        Livewire::test(ViewProduct::class, ['record' => $product->id])
            ->assertFormFieldIsDisabled('price')
            ->assertSeeLivewire(ChangeHistoryRelationManager::class);
        $this->get(ProductResource::getUrl('view', ['record' => $otherProduct]))->assertNotFound();

        $staffEntry = $product->changeHistory()->where('event', 'Updated')->sole();
        $customerEntry = activity()->performedOn($product)->causedBy($customer)->log('Customer update');
        $otherEntry = activity()->performedOn($otherProduct)->causedBy($admin)->log('Other product');
        $promoEntry = activity()->performedOn($promoCode)->causedBy($admin)->log('Promo code update');

        $history = Livewire::test(ChangeHistoryRelationManager::class, [
            'ownerRecord' => $product,
            'pageClass' => ViewProduct::class,
        ])->assertCanSeeTableRecords([$staffEntry])
            ->assertCanNotSeeTableRecords([$customerEntry, $otherEntry, $promoEntry])
            ->assertTableActionVisible('open', $staffEntry)
            ->assertSee('target="_blank"', false);
        $description = $history->instance()->getTable()->getColumn('description')->record($staffEntry);
        $this->assertMatchesRegularExpression('/^Цена: 1000(?:\.00)? → 1200(?:\.00)?$/', $description->getTooltip()->toHtml());

        $this->get(ActivityLogResource::getUrl('view', ['record' => $staffEntry]))->assertOk();
        $this->get(ActivityLogResource::getUrl('view', ['record' => $customerEntry]))->assertForbidden();
        $this->get(ActivityLogResource::getUrl('view', ['record' => $otherEntry]))->assertForbidden();
        $this->get(ActivityLogResource::getUrl('index'))->assertForbidden();
    }
}
