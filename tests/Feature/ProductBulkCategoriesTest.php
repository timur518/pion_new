<?php

namespace Tests\Feature;

use App\Filament\Resources\Products\Pages\ListProducts;
use App\Models\Category;
use App\Models\City;
use App\Models\Product;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class ProductBulkCategoriesTest extends TestCase
{
    use RefreshDatabase;

    public function test_bulk_add_keeps_existing_categories_and_respects_product_access(): void
    {
        $city = City::create(['name' => 'Казань']);
        $otherCity = City::create(['name' => 'Ижевск']);
        $existing = Category::create(['name' => 'Букеты']);
        $firstCategory = Category::create(['name' => 'Розы']);
        $secondCategory = Category::create(['name' => 'Подарки']);

        $first = Product::create(['name' => 'Первый букет', 'price' => 1000]);
        $second = Product::create(['name' => 'Второй букет', 'price' => 1000]);
        $other = Product::create(['name' => 'Букет другого города', 'price' => 1000]);
        $first->cities()->attach($city);
        $second->cities()->attach($city);
        $other->cities()->attach($otherCity);
        $first->categories()->attach([$existing->id, $firstCategory->id]);

        Filament::setCurrentPanel(Filament::getPanel('admin'));
        $admin = User::factory()->create(['city_id' => $city->id]);
        $admin->assignRole(Role::findOrCreate('city_admin', 'web'));
        foreach (['ViewAny:Product', 'Update:Product'] as $permission) {
            $admin->givePermissionTo(Permission::findOrCreate($permission, 'web'));
        }
        $this->actingAs($admin);
        Filament::bootCurrentPanel();

        $data = ['category_ids' => [$firstCategory->id, $secondCategory->id]];
        $page = Livewire::test(ListProducts::class);
        $page->callTableBulkAction('add_to_categories', [$first, $second, $other], data: $data)
            ->assertHasNoTableBulkActionErrors();
        $page->callTableBulkAction('add_to_categories', [$first, $second], data: $data)
            ->assertHasNoTableBulkActionErrors();

        $this->assertEqualsCanonicalizing(
            [$existing->id, $firstCategory->id, $secondCategory->id],
            $first->categories()->pluck('categories.id')->all(),
        );
        $this->assertEqualsCanonicalizing(
            [$firstCategory->id, $secondCategory->id],
            $second->categories()->pluck('categories.id')->all(),
        );
        $this->assertSame([], $other->categories()->pluck('categories.id')->all());

        $admin->revokePermissionTo('Update:Product');
        Livewire::test(ListProducts::class)
            ->callTableBulkAction('add_to_categories', [$second], data: ['category_ids' => [$existing->id]]);
        $this->assertFalse($second->categories()->whereKey($existing->id)->exists());
    }
}
