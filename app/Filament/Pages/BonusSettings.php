<?php

namespace App\Filament\Pages;

use App\Models\SiteSetting;
use App\Models\User;
use App\Services\BonusService;
use BezhanSalleh\FilamentShield\Traits\HasPageShield;
use Filament\Facades\Filament;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class BonusSettings extends Page
{
    use HasPageShield;

    protected static ?string $title = 'Бонусная система';

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-gift';

    protected static string|\UnitEnum|null $navigationGroup = 'Настройки';

    protected static ?int $navigationSort = 3;

    protected string $view = 'filament.pages.bonus-settings';

    public ?array $data = [];

    public static function canAccess(): bool
    {
        $panel = Filament::getCurrentOrDefaultPanel();
        $user = $panel?->auth()->user();

        return $user instanceof User
            && $user->canAccessPanel($panel)
            && ($user->hasRole('super_admin') || $user->can(static::getPagePermission() ?? 'View:BonusSettings'));
    }

    public function mount(BonusService $bonuses): void
    {
        $this->form->fill($bonuses->settings());
    }

    public function hydrate(): void
    {
        abort_unless(static::canAccess(), 403);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Статус программы')
                    ->icon('heroicon-o-power')
                    ->schema([
                        Toggle::make('enabled')
                            ->label('Включить бонусную систему')
                            ->helperText('Управляет доступностью начисления и списания баллов.'),
                    ]),
                Section::make('Начисление')
                    ->icon('heroicon-o-plus-circle')
                    ->columns(2)
                    ->schema([
                        TextInput::make('earn_percent')
                            ->label('Процент начисления')
                            ->suffix('%')
                            ->numeric()
                            ->step(0.01)
                            ->rule('decimal:0,2')
                            ->minValue(0)
                            ->maxValue(100)
                            ->required(),
                        Toggle::make('earn_on_delivery')
                            ->label('Начислять баллы за доставку'),
                        Toggle::make('earn_on_sale_items')
                            ->label('Начислять баллы за товары со скидкой'),
                        Toggle::make('earn_with_promo')
                            ->label('Начислять баллы при использовании промокода'),
                    ]),
                Section::make('Списание')
                    ->icon('heroicon-o-minus-circle')
                    ->columns(2)
                    ->schema([
                        TextInput::make('max_spend_percent')
                            ->label('Максимальный процент оплаты бонусами')
                            ->suffix('%')
                            ->numeric()
                            ->step(0.01)
                            ->rule('decimal:0,2')
                            ->minValue(0)
                            ->maxValue(99.99)
                            ->required(),
                        Toggle::make('spend_with_promo')
                            ->label('Разрешить списание при использовании промокода'),
                        TextInput::make('minimum_order_rubles')
                            ->label('Минимальная сумма заказа для списания')
                            ->suffix('₽')
                            ->integer()
                            ->minValue(0)
                            ->maxValue(2147483647)
                            ->required(),
                        TextInput::make('minimum_spend_points')
                            ->label('Минимальное количество баллов для списания')
                            ->integer()
                            ->minValue(1)
                            ->maxValue(2147483647)
                            ->required(),
                    ]),
                Section::make('Приветственные баллы')
                    ->icon('heroicon-o-gift')
                    ->columns(2)
                    ->schema([
                        Toggle::make('welcome_enabled')
                            ->label('Начислять баллы при регистрации'),
                        TextInput::make('welcome_points')
                            ->label('Количество приветственных баллов')
                            ->integer()
                            ->minValue(0)
                            ->maxValue(2147483647)
                            ->required(),
                    ]),
            ])
            ->columns(1)
            ->statePath('data');
    }

    public function save(): void
    {
        abort_unless(static::canAccess(), 403);

        $data = $this->form->getState();
        $settings = SiteSetting::query()->first() ?? new SiteSetting;
        $settings->bonus_settings = $data;
        $settings->save();

        Notification::make()->title('Настройки бонусной системы сохранены')->success()->send();
    }
}
