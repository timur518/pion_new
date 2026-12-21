<?php

namespace App\Filament\Pages;

use App\Filament\Resources\Users\UserResource;
use App\Models\User;
use App\Services\BonusService;
use Filament\Forms\Components\TextInput;
use Filament\Pages\Page;
use Filament\Schemas\Schema;

class BonusTerminal extends Page
{
    protected static ?string $title = 'Бонусный терминал';

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-calculator';

    protected static string|\UnitEnum|null $navigationGroup = 'Пользователи';

    protected string $view = 'filament.pages.bonus-terminal';

    public ?array $data = [];

    public ?array $result = null;

    public bool $customerNotFound = false;

    public static function canAccess(): bool
    {
        return UserResource::canViewAny();
    }

    public function mount(): void
    {
        $this->form->fill();
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('phone')
                ->label('Телефон покупателя')
                ->placeholder('+7 (___) ___-__-__')
                ->prefixIcon('heroicon-o-phone')
                ->autocomplete('tel')
                ->tel()
                ->maxLength(30)
                ->required(),
            TextInput::make('amount')
                ->label('Сумма покупки')
                ->placeholder('0,00')
                ->suffix('₽')
                ->inputMode('decimal')
                ->numeric()
                ->step(0.01)
                ->minValue(0)
                ->maxValue(99999999.99)
                ->rule('decimal:0,2')
                ->required(),
        ])->columns(1)->statePath('data');
    }

    public function checkBalance(BonusService $bonuses): void
    {
        abort_unless(static::canAccess(), 403);

        $this->result = null;
        $this->customerNotFound = false;
        $data = $this->form->getState();
        $digits = preg_replace('/\D/', '', $data['phone']);
        if (strlen($digits) < 10 || strlen($digits) > 11 || (strlen($digits) === 11 && ! in_array($digits[0], ['7', '8'], true))) {
            $this->addError('data.phone', 'Введите номер телефона в формате +7 (999) 999-99-99.');

            return;
        }

        $phone = (new User(['phone' => $data['phone']]))->phone;
        $customer = UserResource::getEloquentQuery()
            ->withCount('orders')
            ->where('phone', $phone)
            ->whereHas('roles', fn ($query) => $query->where('name', 'customer'))
            ->first();
        $this->customerNotFound = $customer === null;

        if ($customer) {
            $kopecks = (int) round((float) $data['amount'] * 100);
            $this->result = [
                'name' => $customer->name,
                'orders_count' => $customer->orders_count,
                'balance' => $customer->bonus_balance,
                'purchase_kopecks' => $kopecks,
                'limit' => $bonuses->spendingLimit($customer, $kopecks, max(0, $kopecks - 100)),
                'enabled' => $bonuses->settings()['enabled'],
            ];
        }
    }
}
