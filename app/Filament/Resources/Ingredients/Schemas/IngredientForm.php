<?php

namespace App\Filament\Resources\Ingredients\Schemas;

use App\Models\City;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Auth;

class IngredientForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Основная информация')
                    ->schema([
                        TextInput::make('name')
                            ->label('Название предмета')
                            ->required()
                            ->maxLength(255)
                            ->disabled(fn () => ! Auth::user()?->hasRole('super_admin'))
                            ->dehydrated()
                            ->validationMessages([
                                'required' => 'Введите название предмета',
                            ]),
//                        TextInput::make('sort_order')
//                            ->label('Порядок сортировки')
//                            ->numeric()
//                            ->default(0),
                        Toggle::make('is_active')
                            ->label('Активен')
                            ->default(true)
                            ->disabled(fn () => ! Auth::user()?->hasRole('super_admin'))
                            ->dehydrated(),
                    ]),

                Section::make('Цена составника')
                    ->schema([
                        Repeater::make('prices')
                            ->label('Укажите цену за штуку')
                            ->relationship(modifyQueryUsing: function ($query) {
                                $user = Auth::user();
                                if ($user && $user->hasRole('city_admin') && $user->city_id) {
                                    $query->where('city_id', $user->city_id);
                                }

                                return $query
                                    ->join('cities', 'cities.id', '=', 'ingredient_prices.city_id')
                                    ->orderBy('cities.name')
                                    ->select('ingredient_prices.*');
                            })
                            ->schema([
                                Select::make('city_id')
                                    ->label('Город')
                                    ->options(function () {
                                        $user = Auth::user();
                                        $query = City::query()->where('is_active', true)->orderBy('name');

                                        if ($user && $user->hasRole('city_admin') && $user->city_id) {
                                            $query->where('id', $user->city_id);
                                        }

                                        return $query->pluck('name', 'id');
                                    })
                                    ->default(function () {
                                        $user = Auth::user();
                                        if ($user && $user->hasRole('city_admin') && $user->city_id) {
                                            return $user->city_id;
                                        }
                                        return null;
                                    })
                                    ->searchable()
                                    ->required()
                                    ->distinct()
                                    ->disableOptionsWhenSelectedInSiblingRepeaterItems()
                                    ->validationMessages([
                                        'required' => 'Выберите город',
                                    ]),
                                TextInput::make('price')
                                    ->label('Цена')
                                    ->numeric()
                                    ->minValue(0)
                                    ->suffix('₽')
                                    ->required()
                                    ->validationMessages([
                                        'required' => 'Введите цену',
                                    ]),
                            ])
                            ->columns(2)
                            ->addActionLabel('Добавить цену')
                            ->deletable(false)
                            ->addable(function (Get $get) {
                                $user = Auth::user();

                                if (! $user || $user->hasRole('super_admin') || ! $user->city_id) {
                                    return true;
                                }

                                $items = $get('prices') ?? [];

                                foreach ($items as $item) {
                                    if ((int) ($item['city_id'] ?? null) === (int) $user->city_id) {
                                        return false;
                                    }
                                }

                                return true;
                            })
                            ->defaultItems(0)
                            ->reorderable(false)
                            ->columnSpanFull(),
                    ]),
            ]);
    }
}
