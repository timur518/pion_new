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

    public function test_city_admin_cannot_run_either_bulk_composition_action(): void
    {
        $city = City::create(['name' => 'Казань']);
        $product = Product::create(['name' => 'Букет', 'price' => 1000]);
        $product->cities()->attach($city);
        $ingredient = Ingredient::create(['name' => 'Роза']);
        $product->ingredients()->attach($ingredient, ['quantity' => 1]);
        $this->signIn('city_admin', $city);

        Livewire::test(ListProducts::class)
            ->assertTableBulkActionHidden('add_ingredients')
            ->assertTableBulkActionHidden('remove_ingredients')
            ->selectTableRecords([$product])
            ->call('mountAction', 'add_ingredients', [], ['table' => true, 'bulk' => true])
            ->assertSet('mountedActions', [])
            ->call('mountAction', 'remove_ingredients', [], ['table' => true, 'bulk' => true])
            ->assertSet('mountedActions', []);

        $this->assertSame([$ingredient->id => 1], $this->composition($product));
    }

    private function composition(Product $product): array
    {
        return $product->ingredients()->pluck('ingredient_product.quantity', 'ingredients.id')->all();
    }

    private function signIn(string $role, ?City $city = null): void
    {
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        $user = User::factory()->create(['city_id' => $city?->id]);
        $user->assignRole(Role::findOrCreate($role, 'web'));
        foreach (['ViewAny:Product', 'Update:Product'] as $permission) {
            $user->givePermissionTo(Permission::findOrCreate($permission, 'web'));
        }
        $this->actingAs($user);
        Filament::bootCurrentPanel();
    }
}
