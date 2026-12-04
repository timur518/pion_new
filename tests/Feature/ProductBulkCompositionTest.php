<?php

namespace Tests\Feature;

use App\Filament\Resources\Products\Pages\ListProducts;
use App\Models\City;
use App\Models\Ingredient;
use App\Models\Product;
use App\Models\User;
use Filament\Facades\Filament;
use Filament\Forms\Components\Repeater;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class ProductBulkCompositionTest extends TestCase
{
    use RefreshDatabase;

    public function test_super_admin_can_set_quantities_and_remove_selected_ingredients(): void
    {
        $this->beforeApplicationDestroyed(Repeater::fake());
        $rose = Ingredient::create(['name' => 'Роза']);
        $tulip = Ingredient::create(['name' => 'Тюльпан']);
        $inactive = Ingredient::create(['name' => 'Упаковка', 'is_active' => false]);
        $first = Product::create(['name' => 'Первый букет', 'price' => 1000]);
        $second = Product::create(['name' => 'Второй букет', 'price' => 1000]);
        $first->ingredients()->attach([$rose->id => ['quantity' => 1], $inactive->id => ['quantity' => 2]]);
        $this->signIn('super_admin');

        $products = [$first, $second];
        $page = Livewire::test(ListProducts::class);
        $page->callTableBulkAction('add_ingredients', $products, data: [
            'composition' => [['ingredient_id' => $rose->id, 'quantity' => 0]],
        ])->assertHasTableBulkActionErrors(['composition.0.quantity']);
        $this->assertSame([$rose->id => 1, $inactive->id => 2], $this->composition($first));

        $page = Livewire::test(ListProducts::class);
        $data = ['composition' => [
            ['ingredient_id' => $rose->id, 'quantity' => 3],
            ['ingredient_id' => $tulip->id, 'quantity' => 5],
        ]];
        $page->callTableBulkAction('add_ingredients', $products, data: $data)->assertHasNoTableBulkActionErrors();
        $page->callTableBulkAction('add_ingredients', $products, data: $data)->assertHasNoTableBulkActionErrors();

        $this->assertEquals([$rose->id => 3, $tulip->id => 5, $inactive->id => 2], $this->composition($first));
        $this->assertEquals([$rose->id => 3, $tulip->id => 5], $this->composition($second));
        $this->assertCount(3, $first->ingredients()->get());
        $this->assertCount(2, $second->ingredients()->get());

        $page->callTableBulkAction('remove_ingredients', $products, data: [
            'ingredient_ids' => [$rose->id, $inactive->id],
        ])->assertHasNoTableBulkActionErrors();

        $this->assertSame([$tulip->id => 5], $this->composition($first));
        $this->assertSame([$tulip->id => 5], $this->composition($second));
    }

    public function test_city_admin_can_change_composition_only_for_products_they_can_edit(): void
    {
        $this->beforeApplicationDestroyed(Repeater::fake());
        $city = City::create(['name' => 'Казань']);
        $otherCity = City::create(['name' => 'Ижевск']);
        $product = Product::create(['name' => 'Букет', 'price' => 1000]);
        $otherProduct = Product::create(['name' => 'Другой букет', 'price' => 1000]);
        $product->cities()->attach($city);
        $otherProduct->cities()->attach($otherCity);
        $ingredient = Ingredient::create(['name' => 'Роза']);
        $product->ingredients()->attach($ingredient, ['quantity' => 1]);
        $otherProduct->ingredients()->attach($ingredient, ['quantity' => 2]);
        $admin = $this->signIn('city_admin', $city);

        $page = Livewire::test(ListProducts::class);
        $page->callTableBulkAction('add_ingredients', [$product, $otherProduct], data: [
            'composition' => [['ingredient_id' => $ingredient->id, 'quantity' => 5]],
        ])->assertHasNoTableBulkActionErrors();
        $this->assertSame([$ingredient->id => 5], $this->composition($product));
        $this->assertSame([$ingredient->id => 2], $this->composition($otherProduct));

        $admin->revokePermissionTo('Update:Product');
        Livewire::test(ListProducts::class)->callTableBulkAction('remove_ingredients', [$product], data: [
            'ingredient_ids' => [$ingredient->id],
        ]);
        $this->assertSame([$ingredient->id => 5], $this->composition($product));

        $admin->givePermissionTo('Update:Product');
        Livewire::test(ListProducts::class)->callTableBulkAction('remove_ingredients', [$product, $otherProduct], data: [
            'ingredient_ids' => [$ingredient->id],
        ])->assertHasNoTableBulkActionErrors();
        $this->assertSame([], $this->composition($product));
        $this->assertSame([$ingredient->id => 2], $this->composition($otherProduct));
    }

    private function composition(Product $product): array
    {
        return $product->ingredients()->pluck('ingredient_product.quantity', 'ingredients.id')->all();
    }

    private function signIn(string $role, ?City $city = null): User
    {
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        $user = User::factory()->create(['city_id' => $city?->id]);
        $user->assignRole(Role::findOrCreate($role, 'web'));
        foreach (['ViewAny:Product', 'Update:Product'] as $permission) {
            $user->givePermissionTo(Permission::findOrCreate($permission, 'web'));
        }
        $this->actingAs($user);
        Filament::bootCurrentPanel();

        return $user;
    }
}
