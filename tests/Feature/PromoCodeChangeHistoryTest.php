<?php

namespace Tests\Feature;

use App\Filament\Resources\ActivityLog\ActivityLogResource;
use App\Filament\Resources\PromoCodes\Pages\EditPromoCode;
use App\Filament\Resources\PromoCodes\Pages\ViewPromoCode;
use App\Filament\Resources\PromoCodes\RelationManagers\ChangeHistoryRelationManager;
use App\Models\City;
use App\Models\PromoCode;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class PromoCodeChangeHistoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_history_shows_changes_by_staff_for_the_current_promo_code_only(): void
    {
        $city = City::create(['name' => 'Казань']);
        $admin = User::factory()->create(['city_id' => $city->id]);
        $admin->assignRole(Role::findOrCreate('city_admin', 'web'));
        foreach (['ViewAny:PromoCode', 'View:PromoCode', 'Update:PromoCode'] as $permission) {
            $admin->givePermissionTo(Permission::findOrCreate($permission, 'web'));
        }
        $customer = User::factory()->create();
        $customer->assignRole(Role::findOrCreate('customer', 'web'));

        $promoCode = PromoCode::create(['code' => 'PROMO', 'discount_percent' => 5]);
        $promoCode->cities()->attach($city);
        $otherPromoCode = PromoCode::create(['code' => 'OTHER']);

        Filament::setCurrentPanel(Filament::getPanel('admin'));
        $this->actingAs($admin);
        Filament::bootCurrentPanel();

        Livewire::test(EditPromoCode::class, ['record' => $promoCode->id])
            ->fillForm(['discount_percent' => 10])
            ->call('save')
            ->assertHasNoFormErrors();
        $staffEntry = $promoCode->changeHistory()->where('event', 'Updated')->sole();
        $customerEntry = activity()->performedOn($promoCode)->causedBy($customer)->log('Customer update');
        $otherEntry = activity()->performedOn($otherPromoCode)->causedBy($admin)->log('Other promo code');

        foreach ([EditPromoCode::class, ViewPromoCode::class] as $page) {
            Livewire::test($page, ['record' => $promoCode->id])
                ->assertSeeLivewire(ChangeHistoryRelationManager::class);
        }

        $history = Livewire::test(ChangeHistoryRelationManager::class, [
            'ownerRecord' => $promoCode,
            'pageClass' => ViewPromoCode::class,
        ])->assertCanSeeTableRecords([$staffEntry])
            ->assertCanNotSeeTableRecords([$customerEntry, $otherEntry])
            ->assertTableActionVisible('open', $staffEntry)
            ->assertSee('target="_blank"', false);
        $description = $history->instance()->getTable()->getColumn('description')->record($staffEntry);
        $this->assertSame('Скидка в процентах: 5 → 10', $description->getTooltip()->toHtml());

        $this->get(ActivityLogResource::getUrl('view', ['record' => $staffEntry]))->assertOk();
        $this->get(ActivityLogResource::getUrl('view', ['record' => $customerEntry]))->assertForbidden();
        $this->get(ActivityLogResource::getUrl('view', ['record' => $otherEntry]))->assertForbidden();
        $this->get(ActivityLogResource::getUrl('index'))->assertForbidden();
    }
}
