<?php

namespace Tests\Feature;

use App\Filament\Resources\Products\Pages\CreateProduct;
use App\Filament\Resources\Products\Pages\EditProduct;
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

class ProductCityAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_city_admin_can_create_and_edit_with_only_their_city_selected(): void
    {
        $own = City::create(['name' => 'Свой город']);
        $other = City::create(['name' => 'Другой город']);
        $category = Category::create(['name' => 'Букеты']);
        $this->signIn('city_admin', $own);

        $create = Livewire::test(CreateProduct::class);
        $this->assertSame([$own->id => $own->name], $create->instance()->form->getFlatFields()['cities']->getOptions());
        $create->fillForm([
            'name' => 'Тестовый букет',
            'price' => 1000,
            'categories' => [$category->id],
            'cities' => [$own->id, $other->id],
        ])->call('create')
            ->assertHasFormErrors(['cities']);
        $this->assertDatabaseCount('products', 0);

        $create->fillForm(['cities' => [$own->id]])->call('create')->assertHasNoFormErrors();
        $product = Product::sole();
        $this->assertSame([$own->id], $product->cities()->pluck('cities.id')->all());

        $product->cities()->attach($other);
        Livewire::test(EditProduct::class, ['record' => $product->getRouteKey()])
            ->assertFormSet(['cities' => [(string) $own->id]])
            ->fillForm(['name' => 'Новое название', 'cities' => [$other->id]])
            ->call('save')
            ->assertHasFormErrors(['cities'])
            ->fillForm(['cities' => [$own->id]])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame('Новое название', $product->fresh()->name);
        $this->assertEqualsCanonicalizing([$own->id, $other->id], $product->cities()->pluck('cities.id')->all());
    }

    public function test_super_admin_can_select_all_cities(): void
    {
        $first = City::create(['name' => 'Первый город']);
        $second = City::create(['name' => 'Второй город']);
        $category = Category::create(['name' => 'Букеты']);
        $this->signIn('super_admin', $first);

        $create = Livewire::test(CreateProduct::class);
        $this->assertEquals(
            [$first->id => $first->name, $second->id => $second->name],
            $create->instance()->form->getFlatFields()['cities']->getOptions(),
        );
        $create->fillForm([
            'name' => 'Тестовый букет',
            'price' => 1000,
            'categories' => [$category->id],
            'cities' => [$first->id, $second->id],
        ])->call('create')
            ->assertHasNoFormErrors();

        $this->assertEqualsCanonicalizing([$first->id, $second->id], Product::sole()->cities()->pluck('cities.id')->all());
    }

    private function signIn(string $role, City $city): void
    {
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        $user = User::factory()->create(['city_id' => $city->id]);
        $user->assignRole(Role::findOrCreate($role, 'web'));
        foreach (['Create:Product', 'Update:Product', 'ViewAny:Product'] as $permission) {
            $user->givePermissionTo(Permission::findOrCreate($permission, 'web'));
        }
        $this->actingAs($user);
        Filament::bootCurrentPanel();
    }
}
