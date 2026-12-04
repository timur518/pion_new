<?php

namespace Tests\Feature;

use App\Filament\Resources\PromoCodes\Pages\CreatePromoCode;
use App\Filament\Resources\PromoCodes\Pages\EditPromoCode;
use App\Filament\Resources\PromoCodes\Pages\ListPromoCodes;
use App\Filament\Resources\PromoCodes\Pages\ViewPromoCode;
use App\Models\City;
use App\Models\PromoCode;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class PromoCodeEditProtectionTest extends TestCase
{
    use RefreshDatabase;

    public function test_protected_promo_code_can_be_edited_by_super_admin_and_viewed_by_city_admin(): void
    {
        $city = City::create(['name' => 'Казань']);
        $otherCity = City::create(['name' => 'Ижевск']);
        $this->signIn('super_admin', $city);

        Livewire::test(CreatePromoCode::class)
            ->assertFormFieldIsVisible('super_admin_only_edit')
            ->fillForm(['code' => 'GLOBAL', 'super_admin_only_edit' => true, 'cities' => [$city->id, $otherCity->id]])
            ->call('create')
            ->assertHasNoFormErrors();

        $promoCode = PromoCode::sole();
        $this->assertTrue($promoCode->super_admin_only_edit);
        $this->assertEqualsCanonicalizing([$city->id, $otherCity->id], $promoCode->cities()->pluck('cities.id')->all());

        Livewire::test(EditPromoCode::class, ['record' => $promoCode->id])
            ->fillForm(['discount_percent' => 10])
            ->call('save')
            ->assertHasNoFormErrors();
        $this->assertEquals(10, $promoCode->fresh()->discount_percent);

        $this->signIn('city_admin', $city);
        Livewire::test(ListPromoCodes::class)
            ->assertTableActionVisible('view', $promoCode)
            ->assertTableActionHidden('edit', $promoCode);
        Livewire::test(ViewPromoCode::class, ['record' => $promoCode->id])
            ->assertFormFieldIsHidden('super_admin_only_edit')
            ->assertFormFieldIsDisabled('code')
            ->assertFormFieldIsDisabled('cities');
        Livewire::test(EditPromoCode::class, ['record' => $promoCode->id])->assertForbidden();
    }

    public function test_city_admin_can_create_and_edit_an_unprotected_promo_code_without_setting_the_switch(): void
    {
        $city = City::create(['name' => 'Казань']);
        $this->signIn('city_admin', $city);

        Livewire::test(CreatePromoCode::class)
            ->assertFormFieldIsHidden('super_admin_only_edit')
            ->fillForm(['code' => 'LOCAL', 'cities' => [$city->id]])
            ->set('data.super_admin_only_edit', true)
            ->call('create')
            ->assertHasNoFormErrors();
        $promoCode = PromoCode::sole();
        $this->assertFalse($promoCode->super_admin_only_edit);

        $edit = Livewire::test(EditPromoCode::class, ['record' => $promoCode->id])
            ->assertFormFieldIsHidden('super_admin_only_edit')
            ->fillForm(['discount_percent' => 5])
            ->set('data.super_admin_only_edit', true)
            ->call('save')
            ->assertHasNoFormErrors();
        $this->assertEquals(5, $promoCode->fresh()->discount_percent);
        $this->assertFalse($promoCode->fresh()->super_admin_only_edit);

        $promoCode->update(['super_admin_only_edit' => true]);
        $edit->set('data.discount_percent', 20)->call('save')->assertForbidden();
        $this->assertEquals(5, $promoCode->fresh()->discount_percent);
    }

    private function signIn(string $role, City $city): void
    {
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        $user = User::factory()->create(['city_id' => $city->id]);
        $user->assignRole(Role::findOrCreate($role, 'web'));
        foreach (['Create:PromoCode', 'Update:PromoCode', 'ViewAny:PromoCode'] as $permission) {
            $user->givePermissionTo(Permission::findOrCreate($permission, 'web'));
        }
        $this->actingAs($user);
        Filament::bootCurrentPanel();
    }
}
