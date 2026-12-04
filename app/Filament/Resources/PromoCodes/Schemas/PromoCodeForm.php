<?php

namespace App\Filament\Resources\PromoCodes\Schemas;

use App\Models\City;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Auth;

class PromoCodeForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Основная информация')
                    ->schema([
                        TextInput::make('code')
                            ->label('Код промокода')
                            ->required()
                            ->unique(ignoreRecord: true)
                            ->alphaDash()
                            ->maxLength(50)
                            ->helperText('Только английские буквы, цифры, дефис и подчёркивание')
                            ->validationMessages([
                                'required' => 'Код промокода обязателен',
                                'unique' => 'Такой промокод уже существует',
                                'alpha_dash' => 'Код может содержать только буквы, цифры, дефис и подчёркивание',
                                'max' => 'Код не должен превышать 50 символов',
                            ]),
                        Toggle::make('super_admin_only_edit')
                            ->label('Редактирование доступно только для главного админа')
                            ->default(false)
                            ->visible(fn (): bool => Auth::user()?->hasRole('super_admin') ?? false)
                            ->dehydrated(fn (): bool => Auth::user()?->hasRole('super_admin') ?? false),
                        TextInput::make('usage_limit')
                            ->label('Количество использований')
                            ->numeric()
                            ->minValue(1)
                            ->helperText('Оставьте пустым для неограниченного использования')
                            ->validationMessages([
                                'numeric' => 'Введите число',
                                'min' => 'Минимальное значение: 1',
                            ]),
                    ])
                    ->columns(1),

                Section::make('Размер скидки')
                    ->schema([
                        TextInput::make('discount_amount')
                            ->label('Скидка в рублях')
                            ->numeric()
                            ->prefix('₽')
                            ->minValue(0)
                            ->disabled(fn ($get) => filled($get('discount_percent')))
                            ->live()
                            ->validationMessages([
                                'numeric' => 'Введите число',
                                'min' => 'Скидка не может быть отрицательной',
                            ]),
                        TextInput::make('discount_percent')
                            ->label('Скидка в %')
                            ->numeric()
                            ->prefix('%')
                            ->minValue(0)
                            ->maxValue(100)
                            ->helperText('⚠️ Нельзя указать одновременно обе скидки')
                            ->disabled(fn ($get) => filled($get('discount_amount')))
                            ->live()
                            ->validationMessages([
                                'numeric' => 'Введите число',
                                'min' => 'Скидка не может быть отрицательной',
                                'max' => 'Скидка не может превышать 100%',
                            ]),
                    ])
                    ->columns(1),

                Section::make('Ограничения по товарам')
                    ->schema([
                        Select::make('products')
                            ->label('Товары')
                            ->relationship(
                                'products',
                                'name',
                                modifyQueryUsing: function ($query) {
                                    $user = Auth::user();
                                    if ($user && $user->hasRole('city_admin') && $user->city_id) {
                                        $query->whereHas('cities', function ($q) use ($user) {
                                            $q->where('cities.id', $user->city_id);
                                        });
                                    }
                                    return $query;
                                }
                            )
                            ->multiple()
                            ->preload()
                            ->searchable()
                            ->helperText('Если не выбрано — промокод действует на все товары')
                            ->disabled(fn ($get) => filled($get('categories')))
                            ->live(),
                        Select::make('categories')
                            ->label('Категории')
                            ->relationship('categories', 'name')
                            ->multiple()
                            ->preload()
                            ->searchable()
                            ->helperText('⚠️ Нельзя выбрать одновременно товары и категории')
                            ->disabled(fn ($get) => filled($get('products')))
                            ->live(),
                    ])
                    ->columns(1),

                Section::make('Дополнительные условия')
                    ->schema([
                        TextInput::make('minimum_cart_amount')
                            ->label('Минимальная сумма корзины')
                            ->numeric()
                            ->prefix('₽')
                            ->minValue(0)
                            ->helperText('Оставьте пустым — без ограничений по сумме'),
                        Toggle::make('is_single_use')
                            ->label('Одноразовое использование')
                            ->helperText('Один пользователь может использовать промокод только один раз')
                            ->default(false),
                        Toggle::make('exclude_sale_products')
                        ->label('Не применять к товарам со скидкой')
                            ->helperText('Промокод не будет применяться к товарам, у которых уже есть цена со скидкой')
                            ->default(false),
                    ])
                    ->columns(1),

                Section::make('Ограничение по дате получения')
                    ->description('Промокод будет действовать только для заказов с выбранной датой доставки/самовывоза в указанном диапазоне. Оставьте пустым — без ограничений по дате доставки.')
                    ->schema([
                        DatePicker::make('delivery_date_from')
                            ->label('Дата доставки от')
                            ->native(false)
                            ->displayFormat('d.m.Y'),
                        DatePicker::make('delivery_date_to')
                            ->label('Дата доставки до')
                            ->native(false)
                            ->displayFormat('d.m.Y')
                            ->afterOrEqual('delivery_date_from')
                            ->validationMessages([
                                'after_or_equal' => 'Дата «до» должна быть не раньше даты «от»',
                            ]),
                    ])
                    ->columns(2),

                Section::make('Ограничение действия')
                    ->schema([
                        Toggle::make('is_active')
                            ->label('Активен')
                            ->default(true),
                        Select::make('cities')
                            ->label('Города')
                            ->relationship(
                                'cities',
                                'name',
                                modifyQueryUsing: function ($query) {
                                    $user = Auth::user();
                                    if ($user && $user->hasRole('city_admin') && $user->city_id) {
                                        $query->where('cities.id', $user->city_id);
                                    } else {
                                        $query->where('is_active', true)->orderBy('sort_order');
                                    }
                                    return $query;
                                }
                            )
                            ->multiple()
                            ->preload()
                            ->searchable()
                            ->default(function () {
                                $user = Auth::user();
                                if ($user && $user->hasRole('city_admin') && $user->city_id) {
                                    return [$user->city_id];
                                }
                                return null;
                            }),
                        DatePicker::make('valid_from')
                            ->label('Срок действия (от)')
                            ->native(false)
                            ->displayFormat('d.m.Y'),
                        DatePicker::make('valid_until')
                            ->label('Срок действия (до)')
                            ->native(false)
                            ->displayFormat('d.m.Y')
                            ->afterOrEqual('valid_from')
                            ->validationMessages([
                                'after_or_equal' => 'Дата окончания должна быть не раньше даты начала',
                            ]),

                    ])
                    ->columns(2),


            ]);
    }
}
